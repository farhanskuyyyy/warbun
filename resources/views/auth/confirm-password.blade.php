<x-auth-layout :title="__('Confirm Password')" :heading="__('Confirm Password')" :inline-errors="['password']"
    :description="__('Enter your password to continue to your account settings.')">
    <form method="POST" action="{{ route('password.confirm') }}" class="auth-form">@csrf
        <x-password-field />
        <button type="submit" class="button-primary auth-submit">{{ __('Confirm') }}</button>
    </form>
</x-auth-layout>
