<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto&display=swap" rel="stylesheet">
    <title></title>

</head>

<body>
<table style="width: 100%; padding-right: 16px; width: 100%; padding-left: 16px; color: #111111">
    <tr style="margin-bottom: 32px !important; display: block">
        <td colspan="2" style="padding: 0;" class="banner">
            <img style="max-width: 100%; max-height: 100%"
                 src="{{ asset('/storage/mail/verification/mail_photo.jpg') }}" alt="jobs">
        </td>
    </tr>


    <tr style="display: block; margin-bottom: 16px !important;">
        <td style="padding: 0;">
            <p style="margin: 0;font-size: 14px; line-height: 21px; font-weight: 700">Dear {{$user['name']}},</p>
        </td>
    </tr>
    <tr style="display: block; margin-bottom: 16px !important;">
        <td style="padding: 0;">
            <p style="margin: 0;font-size: 14px; line-height: 21px; font-weight: 500">
                @if($user->hasRole(\App\Enums\RoleEnum::DELIVERY_ACCOUNT->value))
                    Welcome to Ecoway! We’re excited to have you join our team as a valued courier. Your role is
                    essential in ensuring the timely and reliable delivery of our services to our customers.
                @else
                    Welcome to Ecoway! We are thrilled to have
                    you join our community of environmentally-conscious individuals dedicated to making a positive
                    impact on
                    our planet.
                @endif
            </p>
        </td>
    </tr>
    <tr style="display: block; margin-bottom: 4px !important;">
        <td style="padding: 0;">
            <p style="margin: 0;font-size: 14px; line-height: 21px; font-weight: 500">
                <span>Your ID:</span>
                <span style="color: #377dff; font-weight: 700">{{ $user['ssid'] }}</span>
            </p>
        </td>
    </tr>
    <tr style="display: block; margin-bottom: 4px !important;">
        <td style="padding: 0;">
            <p style="margin: 0;font-size: 14px; line-height: 21px; font-weight: 500">
                <span>Your Password:</span>
                <span style="color: #377dff; font-weight: 700">{{ $password }}</span>
            </p>
        </td>
    </tr>
    <tr style="display: block; margin-bottom: 16px !important;">
        <td style="padding: 0;">
            <p style="margin: 0;font-size: 14px; line-height: 21px; font-weight: 500">
                <span>Your Financial Password:</span>
                <span style="color: #377dff; font-weight: 700">{{ $finance_password }}</span>
            </p>
        </td>
    </tr>
    <tr style="display: block; margin-bottom: 8px !important;">
        <td style="padding: 0;">
            <p style="margin: 0;font-weight: 700; font-size: 14px; line-height: 21px">Please remember:</p>
        </td>
    </tr>
    <tr style="display: block; margin-bottom: 16px !important;">
        <td style="padding: 0;">
            <ul style="padding: 0; padding-left: 8px; margin: 0; font-size: 14px; font-weight: 500; line-height: 21px">
                <li>Protect Your Password: Keep your passwords confidential and never share them with anyone.</li>
                <li>Beware of Phishing: Be cautious of emails or messages asking for your password or personal
                    information.
                </li>
                <li>Report Suspicious Activity: If you notice any unusual activity or unauthorized access, report it
                    immediately to our support team.
                </li>
            </ul>
        </td>
    </tr>
    <tr style="display: block; height: 24px">
        <td style="padding: 0;">
            <p style="margin: 0;font-weight: 500; font-size: 14px; line-height: 24px">Best regards,</p>
        </td>
    </tr>
    <tr style="display: block; margin-bottom: 32px !important; height: 21px">
        <td style="padding: 0;">
            <p style="margin: 0;font-weight: 700; font-size: 14px; line-height: 21px">ECOWAY TEAM</p>
        </td>
    </tr>
    <tr style="display: block; margin-bottom: 48px !important;">
        <td style="padding: 0; display: block; margin-left: auto">
            <a
                target="_blank"
                href="{{ config('company.app_front_url') }}/login"
                style="display: flex; text-decoration: none; margin-left: auto; border-radius: 32px; width: 124px; height: 40px; background-color: #377dff">
                <span
                    style="line-height: 21px; width: 100%; padding: 10px 0px 12px; font-weight: 500; font-size: 14px; color: white !important;text-align: center">Sign in</span>
            </a>
        </td>
    </tr>
    <tr style="background-color: #a7a7a7; margin-bottom: 24px !important; height: 1px; display: block"/>

</table>
<table
    style="width: 100%;  max-width: fit-content; margin-right: auto; margin-left: auto; padding-right: 16px; width: 100%; padding-left: 16px; color: #111111">
    <tbody style="display: block">
    <tr style="padding: 0">
        <td style="display: flex; font-size: 12px; padding-top: 2px !important;line-height: 18px; font-weight: 500; padding-right: 8px !important;">
            <p style="margin: 0; white-space: nowrap">Call center</p>
        </td>
        <td>
            <a style="font-size: 12px; text-decoration: none;  line-height: 18px; color: #111111"
               href="tel:{{ config('company.call_center') }}"
               target="_blank">{{ config('company.call_center') . config('company.call_center_text')}}
            </a>
        </td>
    </tr>
    <tr style="padding: 0">
        <td style="display: flex; font-size: 12px; padding-top: 2px !important; line-height: 18px; font-weight: 500; padding-right: 8px !important;">
            <p style="margin: 0; white-space: nowrap">Partner support:</p>
        </td>
        <td>
            <a style="font-size: 12px; text-decoration: none;  line-height: 18px; color: #111111"
               href="tel:{{ config('company.partner_support') }}"
               target="_blank">{{ config('company.partner_support') . config('company.partner_support_text')}}
            </a>
        </td>
    </tr>
    <tr style="padding: 0">
        <td style="display: flex; font-size: 12px; padding-top: 2px !important; line-height: 18px; font-weight: 500; padding-right: 8px !important;">
            <p style="margin: 0; white-space: nowrap">Email:</p>
        </td>
        <td>
            <a style="font-size: 12px; text-decoration: none;  line-height: 18px; color: #111111"
               href="tel:{{ config('company.email') }}"
               target="_blank">{{ config('company.email') . config('company.email_text')}}
            </a>
        </td>
    </tr>
    <tr style="max-width: fit-content; display: block; margin-left: auto; margin-right: auto; margin-top: 16px">
        <td style="display: flex;padding: 0; margin-left: auto; margin-right: auto">
            <a style="width: 32px; height: 32px; margin-right: 28px" href="{{ config('company.icons_link.facebook') }}"
               target="_blank">
                <img style="width: 32px; height: 32px"
                     src="{{ asset('/storage/mail/verification/facebook.png') }}"
                     alt="subscribe">
            </a>
            <a style="width: 32px; height: 32px; margin-right: 28px" href="{{ config('company.icons_link.instagram') }}"
               target="_blank">
                <img style="width: 32px; height: 32px"
                     src="{{ asset('/storage/mail/verification/instagram.png') }}"
                     alt="subscribe">
            </a>
            <a style="width: 32px; height: 32px; margin-right: 28px" href="{{ config('company.icons_link.youtube') }}"
               target="_blank">
                <img style="width: 32px; height: 32px"
                     src="{{ asset('/storage/mail/verification/youtube.png') }}"
                     alt="subscribe">
            </a>
            <a style="width: 32px; height: 32px;" href="{{ config('company.icons_link.telegram') }}"
               target="_blank">
                <img style="width: 32px; height: 32px"
                     src="{{ asset('/storage/mail/verification/telegram.png') }}"
                     alt="subscribe">
            </a>
        </td>

    </tr>
    </tbody>
</table>
</table>
</body>
</html>

