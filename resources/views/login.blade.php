<x-simple-page title="Sign in">
    <h1 class="step-title text-[28px]">Sign in</h1>
    <form method="post" action="/login" class="mt-5">
        @csrf
        <label for="name" class="label">Name you use in RP</label>
        <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus maxlength="60"
               autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false"
               placeholder="CaptainLuffy Cavallero" class="field" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
        @error('name')<p id="name-error" class="mt-2 font-medium text-press">{{ $message }}</p>@enderror
        <p class="mt-2 text-[15px] text-soft">Capital letters count. You sign in again each day after 4:00 AM.</p>
        <button class="btn-main mt-5 w-full">Enter</button>
    </form>
</x-simple-page>
