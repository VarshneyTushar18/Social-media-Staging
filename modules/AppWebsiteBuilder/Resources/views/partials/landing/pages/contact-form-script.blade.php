<script>
    (function () {
        var form = document.getElementById('lp-contact-inquiry-form');
        if (!form || form.dataset.lpBound === '1') {
            return;
        }
        form.dataset.lpBound = '1';
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (!form.reportValidity()) {
                return;
            }
            var mailto = (form.getAttribute('data-mailto') || '').trim();
            var email = (form.querySelector('[name="email"]') || {}).value || '';
            var phone = (form.querySelector('[name="phone"]') || {}).value || '';
            var subject = (form.querySelector('[name="subject"]') || {}).value || '';
            var message = (form.querySelector('[name="message"]') || {}).value || '';
            var body = (phone ? 'Phone: ' + phone + '\n\n' : '') + message;
            if (mailto) {
                var intro = email ? 'From: ' + email + '\n\n' : '';
                window.location.href = 'mailto:' + mailto +
                    '?subject=' + encodeURIComponent(subject) +
                    '&body=' + encodeURIComponent(intro + body);
            } else {
                window.alert(@json(__('Thank you! Your message has been recorded. We will be in touch soon.')));
                form.reset();
            }
        });
    })();
</script>