<x-guest-layout>
    <div class="text-center mb-4">
        <h4>Student Portal Sign Up</h4>
        <p class="text-muted">Create your student account. Enter your admission code now, or sign up first and activate inside your dashboard.</p>
    </div>

    <form class="row g-3" method="POST" action="{{ route('student.register') }}">
        @csrf

        <!-- First Name -->
        <div class="col-sm-6">
            <label for="inputFirstName" class="form-label">First Name</label>
            <input type="text" class="form-control @error('first_name') is-invalid @enderror" id="inputFirstName" name="first_name" value="{{ old('first_name') }}" required autofocus placeholder="John">
            @error('first_name')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <!-- Last Name -->
        <div class="col-sm-6">
            <label for="inputLastName" class="form-label">Last Name</label>
            <input type="text" class="form-control @error('last_name') is-invalid @enderror" id="inputLastName" name="last_name" value="{{ old('last_name') }}" required placeholder="Doe">
            @error('last_name')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <!-- Email Address -->
        <div class="col-12">
            <label for="inputEmailAddress" class="form-label">Email Address</label>
            <input type="email" class="form-control @error('email') is-invalid @enderror" id="inputEmailAddress" name="email" value="{{ old('email') }}" required placeholder="student@example.com">
            @error('email')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <!-- Admission Code (Optional) -->
        <div class="col-12">
            <label for="inputAdmissionCode" class="form-label">Admission Code <span class="text-muted small">(Optional)</span></label>
            <input type="text" class="form-control text-uppercase @error('admission_code') is-invalid @enderror" id="inputAdmissionCode" name="admission_code" value="{{ old('admission_code') }}" placeholder="ADM-XXXX-XXXX">
            <small class="text-muted">If your admin already gave you a code, enter it to activate right away. Otherwise leave blank and activate in your dashboard.</small>
            @error('admission_code')
                <span class="invalid-feedback d-block" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <!-- Password -->
        <div class="col-12">
            <label for="inputChoosePassword" class="form-label">Password</label>
            <div class="input-group" id="show_hide_password">
                <input type="password" class="form-control border-end-0 @error('password') is-invalid @enderror" id="inputChoosePassword" name="password" required autocomplete="new-password" placeholder="Choose Password">
                <a href="javascript:;" class="input-group-text bg-transparent"><i class='bx bx-hide'></i></a>
                @error('password')
                    <span class="invalid-feedback" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                @enderror
            </div>
        </div>

        <!-- Confirm Password -->
        <div class="col-12">
            <label for="inputConfirmPassword" class="form-label">Confirm Password</label>
            <div class="input-group" id="show_hide_confirm_password">
                <input type="password" class="form-control border-end-0" id="inputConfirmPassword" name="password_confirmation" required autocomplete="new-password" placeholder="Confirm Password">
                <a href="javascript:;" class="input-group-text bg-transparent"><i class='bx bx-hide'></i></a>
            </div>
        </div>

        <!-- Submit Button -->
        <div class="col-12">
            <div class="d-grid">
                <button type="submit" class="btn btn-primary"><i class="bx bx-user"></i>Sign Up as Student</button>
            </div>
        </div>

        <div class="col-12">
            <div class="text-center">
                <p class="mb-0">Already have an account? <a href="{{ route('student.login') }}">Log in here</a></p>
            </div>
        </div>
    </form>

    @push('scripts')
    <script>
        $(document).ready(function () {
            $("#show_hide_password a").on('click', function (event) {
                event.preventDefault();
                if ($('#show_hide_password input').attr("type") == "text") {
                    $('#show_hide_password input').attr('type', 'password');
                    $('#show_hide_password i').addClass("bx-hide");
                    $('#show_hide_password i').removeClass("bx-show");
                } else if ($('#show_hide_password input').attr("type") == "password") {
                    $('#show_hide_password input').attr('type', 'text');
                    $('#show_hide_password i').removeClass("bx-hide");
                    $('#show_hide_password i').addClass("bx-show");
                }
            });
            $("#show_hide_confirm_password a").on('click', function (event) {
                event.preventDefault();
                if ($('#show_hide_confirm_password input').attr("type") == "text") {
                    $('#show_hide_confirm_password input').attr('type', 'password');
                    $('#show_hide_confirm_password i').addClass("bx-hide");
                    $('#show_hide_confirm_password i').removeClass("bx-show");
                } else if ($('#show_hide_confirm_password input').attr("type") == "password") {
                    $('#show_hide_confirm_password input').attr('type', 'text');
                    $('#show_hide_confirm_password i').removeClass("bx-hide");
                    $('#show_hide_confirm_password i').addClass("bx-show");
                }
            });
        });
    </script>
    @endpush
</x-guest-layout>
