<x-simple-page title="Admin">
    <h1 class="step-title text-[28px]">Admin</h1>
    <form method="post" action="/admin/login" class="mt-5">
        @csrf
        <label for="password" class="label">Password</label>
        <input type="password" id="password" name="password" required autofocus autocomplete="current-password" class="field">
        @error('password')<p class="mt-2 font-medium text-press">{{ $message }}</p>@enderror
        <button class="btn-main mt-5 w-full">Enter</button>
    </form>
</x-simple-page>
