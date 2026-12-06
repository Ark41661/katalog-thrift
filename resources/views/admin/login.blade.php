<x-layouts.auth title="Admin Login" subtitle="Akses khusus administrator platform." badge="Super Admin">
    <form method="POST" action="{{ route('admin.login.submit') }}" class="space-y-4">
        @csrf
        <div>
            <label for="username" class="label-editorial">Username atau Email Admin</label>
            <input id="username" name="username" type="text" value="{{ old('username') }}" placeholder="admin@thrifthub.id" required autofocus autocomplete="username" class="input-editorial">
        </div>

        <div>
            <label for="password" class="label-editorial">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="input-editorial">
        </div>

        <button type="submit" class="btn-charcoal w-full">Masuk Admin</button>
    </form>
</x-layouts.auth>
