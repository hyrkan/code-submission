<!-- Send Admission Code via Email Modal -->
<div class="modal fade" id="sendCodeEmailModal" tabindex="-1" aria-labelledby="sendCodeEmailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" id="sendCodeEmailForm" action="">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="sendCodeEmailModalLabel">
                        <i class="bx bx-envelope text-primary me-1"></i> {{ __('Send Admission Code via Email') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border mb-3 py-2">
                        <div class="small text-muted">{{ __('Student') }}: <strong class="text-dark" id="modalStudentName">—</strong></div>
                        <div class="small text-muted mt-1">{{ __('Admission Code') }}: <code class="fw-bold text-primary fs-6" id="modalAdmissionCode">—</code></div>
                    </div>

                    <div class="mb-2">
                        <label for="modalRecipientEmail" class="form-label">{{ __('Recipient Email Address') }} <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="modalRecipientEmail" name="email" required placeholder="student@example.com">
                        <div class="form-text">{{ __('The student will receive their admission code and activation instructions at this email.') }}</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="bx bx-send"></i> {{ __('Send Email') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function copyTextToClipboard(text, btn, copiedLabel) {
    function showFeedback() {
        if (!btn) return;
        var original = btn.innerHTML;
        btn.innerHTML = copiedLabel || '<i class="bx bx-check"></i>';
        setTimeout(function () {
            btn.innerHTML = original;
        }, 1600);
    }

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(showFeedback).catch(function () {
            fallbackCopy(text, showFeedback);
        });
        return;
    }

    fallbackCopy(text, showFeedback);
}

function fallbackCopy(text, onSuccess) {
    var textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'fixed';
    textarea.style.top = '-9999px';
    document.body.appendChild(textarea);
    textarea.select();
    try {
        if (document.execCommand('copy')) {
            onSuccess();
        }
    } finally {
        document.body.removeChild(textarea);
    }
}

function copyAdmissionCode(code, btn, showText) {
    var label = showText ? '<i class="bx bx-check"></i> Copied!' : '<i class="bx bx-check m-0"></i>';
    copyTextToClipboard(code, btn, label);
}

function copyMessengerInvite(studentName, code, scope, btn, showText) {
    var registerUrl = @json(route('student.register'));
    var loginUrl = @json(route('student.login'));
    var scopePart = scope ? ' (' + scope + ')' : '';
    var message = 'Hi ' + studentName + ',\n'
        + 'Your student admission code' + scopePart + ' is: ' + code + '\n\n'
        + 'How to activate:\n'
        + '- New account: Register at ' + registerUrl + ' and enter your code.\n'
        + '- Already registered: Log in at ' + loginUrl + ' and enter the code on your dashboard.';

    var label = showText ? '<i class="bx bx-check"></i> Copied!' : '<i class="bx bx-check m-0"></i>';
    copyTextToClipboard(message, btn, label);
}

function openSendEmailModal(actionUrl, studentName, code, email) {
    var form = document.getElementById('sendCodeEmailForm');
    var nameEl = document.getElementById('modalStudentName');
    var codeEl = document.getElementById('modalAdmissionCode');
    var emailInput = document.getElementById('modalRecipientEmail');

    form.setAttribute('action', actionUrl);
    nameEl.textContent = studentName || 'Student';
    codeEl.textContent = code || '';
    emailInput.value = email || '';

    var modalEl = document.getElementById('sendCodeEmailModal');
    if (window.bootstrap && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}
</script>
@endpush
