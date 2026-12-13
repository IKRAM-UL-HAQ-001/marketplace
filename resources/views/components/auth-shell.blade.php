@props(['title', 'sub' => null, 'art' => 'sofa', 'palette' => 'sun', 'pitch' => null])
<section class="auth">
    <aside class="auth__side" aria-hidden="true">
        <div class="auth__lattice"></div>
        <x-art :name="$art" :palette="$palette" class="auth__art"/>
        <p class="auth__pitch">{{ $pitch ?? __('auth.pitch') }}</p>
    </aside>
    <div class="auth__main">
        <div class="auth__box">
            <h1 class="display">{{ $title }}</h1>
            @if($sub)<p class="auth__sub">{{ $sub }}</p>@endif
            {{ $slot }}
        </div>
    </div>
</section>
