<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Výběr pípnutí</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 2rem;
            background-color: #f5f5f5;
        }
        table {
            border-collapse: collapse;
            width: 100%;
            margin: 1rem 0;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 0.8rem;
            text-align: left;
        }
        th {
            background-color: #e0e0e0;
        }
        button {
            padding: 0.5rem 1rem;
            cursor: pointer;
        }
        .description {
            font-style: italic;
            color: #555;
        }
    </style>
</head>
<body>

    <h1>Výběr pípnutí</h1>

    <table>
        <thead>
            <tr>
                <th>Název</th>
                <th>Frekvence (Hz)</th>
                <th>Délka (ms)</th>
                <th>Typ tónu</th>
                <th>Popis</th>
                <th>Přehrát</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Beep 1</td>
                <td>800</td>
                <td>100</td>
                <td>Square</td>
                <td class="description">Krátký vysoký tón</td>
                <td><button onclick="playBeep(800, 100, 'square')">Přehrát</button></td>
            </tr>
            <tr>
                <td>Beep 2</td>
                <td>600</td>
                <td>150</td>
                <td>Sine</td>
                <td class="description">Střední tón</td>
                <td><button onclick="playBeep(600, 150, 'sine')">Přehrát</button></td>
            </tr>
            <tr>
                <td>Beep 3</td>
                <td>400</td>
                <td>200</td>
                <td>Sawtooth</td>
                <td class="description">Nízký tón</td>
                <td><button onclick="playBeep(400, 200, 'sawtooth')">Přehrát</button></td>
            </tr>
            <tr>
                <td>Beep 4</td>
                <td>1000</td>
                <td>50</td>
                <td>Square</td>
                <td class="description">Velmi krátké pípnutí</td>
                <td><button onclick="playBeep(1000, 50, 'square')">Přehrát</button></td>
            </tr>
            <tr>
                <td>Beep 5</td>
                <td>500</td>
                <td>300</td>
                <td>Triangle</td>
                <td class="description">Jemný tón</td>
                <td><button onclick="playBeep(500, 300, 'triangle')">Přehrát</button></td>
            </tr>
        </tbody>
    </table>

    <script>
        function playBeep(frequency, duration, type) {
            try {
                const context = new (window.AudioContext || window.webkitAudioContext)();
                const oscillator = context.createOscillator();
                const gainNode = context.createGain();

                oscillator.connect(gainNode);
                gainNode.connect(context.destination);

                oscillator.type = type || 'square';
                oscillator.frequency.value = frequency;
                gainNode.gain.value = 0.1;

                oscillator.start();
                setTimeout(() => {
                    oscillator.stop();
                }, duration);
            } catch (e) {
                alert("Zvuková funkce není podporována v tomto prohlížeči.");
            }
        }
    </script>

</body>
</html>