(function () {
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    var answers = document.querySelectorAll('.saggar-rows--faq textarea');
    var target = answers[0] || null;
    answers.forEach(function (answer) {
        answer.addEventListener('focus', function () {
            target = answer;
        });
    });

    document.querySelectorAll('.saggar-tokens [data-token]').forEach(function (chip) {
        chip.addEventListener('click', function () {
            if (!target) {
                return;
            }
            var token = chip.dataset.token;
            var start = target.selectionStart;
            var end = target.selectionEnd;
            target.setRangeText(token, start, end, 'end');
            target.focus();
            target.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });
})();
