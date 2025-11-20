document.addEventListener('DOMContentLoaded', function () {
    const state = window.diaryState;
    const viewButtons = document.querySelectorAll('.view-btn');
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    const periodEl = document.getElementById('currentPeriod');
    const contentEl = document.getElementById('diaryContent');
    const modal = document.getElementById('noteModal');
    const closeBtn = document.querySelector('.close');
    const saveBtn = document.getElementById('saveNoteBtn');
    const noteText = document.getElementById('noteText');
    const modalDateEl = document.getElementById('modalDate');

    let currentDate = state.date;

    // Načtení pohledu
    function loadView(view, date) {
        const params = new URLSearchParams({ view, date });
        if (view === 'month') {
            const d = new Date(date);
            params.set('m', d.getMonth() + 1);
            params.set('y', d.getFullYear());
        }

        fetch(`api/get-view.php?${params}`)
            .then(res => res.text())
            .then(html => {
                contentEl.innerHTML = html;
                periodEl.textContent = window.diaryPeriod || 'Načítání...';
                attachEventListeners();
                loadAllNotes();
            });
    }

    // Přepínání pohledu
    viewButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            viewButtons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            state.view = btn.dataset.view;
            localStorage.setItem('diaryView', state.view);
            loadView(state.view, currentDate);
        });
    });

    // Navigace
    prevBtn.onclick = () => navigate(-1);
    nextBtn.onclick = () => navigate(1);

    function navigate(direction) {
        const d = new Date(currentDate);
        if (state.view === 'month') {
            d.setMonth(d.getMonth() + direction);
        } else if (state.view === 'week') {
            d.setDate(d.getDate() + 7 * direction);
        } else if (state.view === 'day') {
            d.setDate(d.getDate() + direction);
        }
        currentDate = d.toISOString().split('T')[0];
        localStorage.setItem('diaryDate', currentDate);
        loadView(state.view, currentDate);
    }

    // Načtení poznámek pro všechny viditelné dny
    function loadAllNotes() {
        document.querySelectorAll('.day[data-date], .week-day[data-date], .day-view[data-date]').forEach(el => {
            const date = el.dataset.date;
            loadNotesForDate(date);
        });
    }

    function loadNotesForDate(date) {
        fetch(`api/load.php?date=${encodeURIComponent(date)}`)
            .then(response => response.text())
            .then(text => {
                const notesEl = document.getElementById(`notes-${date}`);
                if (notesEl) notesEl.textContent = text || '';
            });
    }

    // Přidání posluchačů pro tlačítka "+"
    function attachEventListeners() {
        document.querySelectorAll('.add-note-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const container = this.closest('[data-date]');
                const date = container.dataset.date;
                window.currentNoteDate = date;
                modalDateEl.textContent = formatDateForDisplay(date);
                noteText.value = '';
                modal.style.display = 'block';
            });
        });
    }

    // Modal
    closeBtn.onclick = () => modal.style.display = 'none';
    window.onclick = (e) => { if (e.target === modal) modal.style.display = 'none'; };

    saveBtn.onclick = function () {
        const text = noteText.value.trim();
        if (!text) return;
        fetch('api/save.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `date=${encodeURIComponent(window.currentNoteDate)}&text=${encodeURIComponent(text)}`
        }).then(() => {
            loadNotesForDate(window.currentNoteDate);
            modal.style.display = 'none';
        });
    };

    // Pomocné funkce
    function formatDateForDisplay(dateStr) {
        const [y, m, d] = dateStr.split('-');
        const monthNames = ['Leden', 'Únor', 'Březen', 'Duben', 'Květen', 'Červen',
            'Červenec', 'Srpen', 'Září', 'Říjen', 'Listopad', 'Prosinec'];
        return `${parseInt(d)}. ${monthNames[parseInt(m)-1]} ${y}`;
    }

    // Inicializace
    document.querySelector(`.view-btn[data-view="${state.view}"]`).classList.add('active');
    loadView(state.view, currentDate);
});

// Funkce pro načtení úvodní stránky
function initHome() {
    document.querySelectorAll('.task-item').forEach(item => {
        item.addEventListener('click', function () {
            const idx = parseInt(this.dataset.index);
            const date = this.dataset.date;
            const zaznam = window.taskList[idx];

            document.getElementById('editIndex').value = idx;
            document.getElementById('originalDate').value = date;
            document.getElementById('editDate').value = date;
            document.getElementById('editText').value = zaznam.text;

            // Pokud začíná časem, extrahujeme ho
            const timeMatch = zaznam.text.match(/^(\d{1,2}:\d{2})\s*/);
            if (timeMatch) {
                document.getElementById('editTime').value = timeMatch[1];
                document.getElementById('editText').value = zaznam.text.replace(/^(\d{1,2}:\d{2})\s*/, '');
            } else {
                document.getElementById('editTime').value = '';
            }

            document.getElementById('editModal').style.display = 'block';
        });
    });

    // Tlačítko přidat úkol
    document.getElementById('addTaskBtn').addEventListener('click', () => {
        window.currentNoteDate = new Date().toISOString().split('T')[0]; // dnešní datum
        document.getElementById('modalDate').textContent = formatDateForDisplay(window.currentNoteDate);
        document.getElementById('noteText').value = '';
        document.getElementById('noteModal').style.display = 'block';
    });

    // Uložení úpravy
    document.getElementById('saveEditBtn').addEventListener('click', () => {
        const idx = document.getElementById('editIndex').value;
        const originalDate = document.getElementById('originalDate').value;
        const newDate = document.getElementById('editDate').value;
        const newTime = document.getElementById('editTime').value;
        let newText = document.getElementById('editText').value.trim();

        if (newTime) {
            newText = newTime + ' ' + newText;
        }

        fetch('api/edit.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `index=${encodeURIComponent(idx)}&originalDate=${encodeURIComponent(originalDate)}&newDate=${encodeURIComponent(newDate)}&newTime=${encodeURIComponent(newTime)}&newText=${encodeURIComponent(newText)}`
        })
        .then(res => res.text())
        .then(text => {
            if (text === 'OK') {
                location.reload(); // obnovíme stránku
            } else {
                alert('Chyba při ukládání: ' + text);
            }
        });
    });

    // Smazání záznamu
    document.getElementById('deleteBtn').addEventListener('click', () => {
        if (!confirm('Opravdu smazat tento úkol?')) return;

        const idx = document.getElementById('editIndex').value;
        const originalDate = document.getElementById('originalDate').value;

        // Odstraníme řádek ze souboru
        fetch('api/edit.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `index=${encodeURIComponent(idx)}&originalDate=${encodeURIComponent(originalDate)}&newDate=&newTime=&newText=DELETE`
        })
        .then(res => res.text())
        .then(text => {
            if (text === 'OK') {
                location.reload();
            } else {
                alert('Chyba při mazání: ' + text);
            }
        });
    });

    // Zavření modálu
    document.querySelector('#editModal .close').onclick = () => {
        document.getElementById('editModal').style.display = 'none';
    };
    window.onclick = (e) => {
        if (e.target === document.getElementById('editModal')) {
            document.getElementById('editModal').style.display = 'none';
        }
    };
}

// Pomocná funkce pro formátování data pro zobrazení
function formatDateForDisplay(dateStr) {
    const [y, m, d] = dateStr.split('-');
    const monthNames = ['Leden', 'Únor', 'Březen', 'Duben', 'Květen', 'Červen',
        'Červenec', 'Srpen', 'Září', 'Říjen', 'Listopad', 'Prosinec'];
    return `${parseInt(d)}. ${monthNames[parseInt(m)-1]} ${y}`;
}

// Spustíme inicializaci, pokud jsme na home.php
if (document.body.id === 'home-page') {
    initHome();
}