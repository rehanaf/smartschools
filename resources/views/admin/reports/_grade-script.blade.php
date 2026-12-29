<script>
    (function () {
        var weights = { tugas: 1 / 3, uts: 1 / 3, uas: 1 / 3 };

        function letterFor(score) {
            if (score >= 90) return 'A';
            if (score >= 80) return 'B';
            if (score >= 70) return 'C';
            return 'D';
        }

        function toneFor(letter) {
            if (letter === 'D') return 'danger';
            if (letter === 'C') return 'warn';
            return 'ok';
        }

        function updateRow(row) {
            var weighted = 0;
            var total = 0;

            ['tugas', 'uts', 'uas'].forEach(function (type) {
                var input = row.querySelector('[data-score="' + type + '"]');
                if (!input || input.value === '') return;

                var value = parseFloat(input.value);
                if (isNaN(value)) return;

                weighted += value * weights[type];
                total += weights[type];
            });

            var final = total > 0 ? Math.round((weighted / total) * 10) / 10 : null;
            var finalCell = row.querySelector('[data-final]');
            var letterCell = row.querySelector('[data-letter]');

            if (finalCell) {
                finalCell.textContent = final === null ? '—' : (Number.isInteger(final) ? String(final) : final.toFixed(1));
            }

            if (letterCell) {
                if (final === null) {
                    letterCell.innerHTML = '<span class="muted">—</span>';
                } else {
                    var letter = letterFor(final);
                    letterCell.innerHTML = '<span class="badge ' + toneFor(letter) + '">' + letter + '</span>';
                }
            }
        }

        document.querySelectorAll('[data-score-row]').forEach(function (row) {
            row.querySelectorAll('.score-input').forEach(function (input) {
                input.addEventListener('input', function () { updateRow(row); });
                input.addEventListener('change', function () { updateRow(row); });
            });
            updateRow(row);
        });
    })();
</script>
