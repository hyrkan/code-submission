<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Student Admission Code</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f4f6f9; color: #1f2937; margin: 0; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; border: 1px solid #e5e7eb;">
        <div style="background-color: #0d6efd; color: #ffffff; padding: 20px 24px;">
            <h2 style="margin: 0; font-size: 20px;">Student Admission Code</h2>
            <p style="margin: 4px 0 0; font-size: 13px; opacity: 0.9;">{{ config('app.name', 'Code Submission') }}</p>
        </div>

        <div style="padding: 24px;">
            <p style="margin-top: 0;">Hi <strong>{{ $student->first_name }} {{ $student->last_name }}</strong>,</p>

            <p style="line-height: 1.5;">
                Your administrator has prepared your student admission code. Use the code below to activate your enrollment and unlock your quizzes.
            </p>

            <div style="background-color: #f8fafc; border: 1px dashed #0d6efd; border-radius: 6px; padding: 16px; text-align: center; margin: 20px 0;">
                <div style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; color: #6b7280; margin-bottom: 6px;">
                    Admission Code
                </div>
                <div style="font-family: 'Courier New', Courier, monospace; font-size: 24px; font-weight: bold; letter-spacing: 2px; color: #0d6efd;">
                    {{ $student->admission_code }}
                </div>
                @if ($student->code_expires_at)
                    <div style="font-size: 12px; color: #b45309; margin-top: 8px;">
                        Expires on {{ $student->code_expires_at->format('M d, Y h:i A') }}
                    </div>
                @endif
            </div>

            <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px; font-size: 14px;">
                @if ($student->student_number)
                    <tr>
                        <td style="padding: 6px 0; color: #6b7280; width: 40%;">Student Number:</td>
                        <td style="padding: 6px 0; font-weight: bold;">{{ $student->student_number }}</td>
                    </tr>
                @endif
                <tr>
                    <td style="padding: 6px 0; color: #6b7280; width: 40%;">Year &amp; Section:</td>
                    <td style="padding: 6px 0; font-weight: bold;">
                        {{ $student->year->name ?? 'N/A' }}@if ($student->section) - {{ $student->section->name }}@endif
                    </td>
                </tr>
            </table>

            <p style="font-weight: bold; margin-bottom: 8px;">How to activate:</p>
            <ul style="padding-left: 20px; line-height: 1.6; margin-top: 0;">
                <li>
                    <strong>New account:</strong> Register at
                    <a href="{{ route('student.register') }}" style="color: #0d6efd;">{{ route('student.register') }}</a>
                    and enter your admission code.
                </li>
                <li>
                    <strong>Already registered:</strong> Log in at
                    <a href="{{ route('student.login') }}" style="color: #0d6efd;">{{ route('student.login') }}</a>
                    and enter the code in the activation box on your dashboard.
                </li>
            </ul>

            @if ($student->is_late_admission)
                <p style="font-size: 13px; color: #92400e; background-color: #fef3c7; padding: 10px 12px; border-radius: 4px; margin-bottom: 0;">
                    Note: Your account is marked as <strong>Late Admission</strong>. Quizzes due before your activation remain hidden unless your instructor grants an exception.
                </p>
            @endif
        </div>
    </div>
</body>
</html>
