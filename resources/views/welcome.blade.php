<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ruang — Campus spaces made simple</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/welcome.js'])
</head>
<body class="ruang-welcome">
    <header class="welcome-nav">
        <a href="{{ route('home') }}" class="welcome-brand">ruang<span>.</span></a>
        <nav aria-label="Main navigation">
            <a href="#how-it-works" class="welcome-nav-link">How it works</a>
            @auth
                <a class="welcome-nav-button" href="{{ route('dashboard') }}">Go to dashboard <span aria-hidden="true">→</span></a>
            @else
                <a class="welcome-nav-link" href="{{ route('login') }}">Log in</a>
                @if (Route::has('register'))
                    <a class="welcome-nav-button" href="{{ route('register') }}">Get started <span aria-hidden="true">→</span></a>
                @endif
            @endauth
        </nav>
    </header>
    <main>
        <section class="welcome-hero">
            <div class="welcome-copy">
                <p class="welcome-context">YOUR CAMPUS, OPENED UP</p>
                <h1>Find your<br><span>space.</span></h1>
                <p class="welcome-intro">From study sessions to big ideas, find the campus space that fits what you need to do.</p>
                <div class="welcome-actions">
                    <a class="welcome-primary" href="{{ auth()->check() ? route('facilities.index') : route('login') }}">Explore facilities <span aria-hidden="true">→</span></a>
                    <a class="welcome-secondary" href="#how-it-works">See how it works <span aria-hidden="true">↓</span></a>
                </div>
                <p class="welcome-tagline">Find it. Book it. Use it.</p>
            </div>
            <div class="campus-panel">
                <div class="campus-panel-top"><span>THE RUANG CAMPUS</span><span>SPACE TO DO MORE</span></div>
                <div class="campus-scene" data-campus-scene aria-label="Illustration of campus buildings. Drag to rotate." role="img"><div class="campus-fallback">A little more room<br>for big ideas.</div></div>
                <div class="campus-panel-bottom"><span>Made for campus life.</span><span>Drag to explore ↔</span></div>
            </div>
        </section>
        <section id="how-it-works" class="welcome-how">
            <div><p class="welcome-section-label">A BETTER WAY TO SHARE SPACE</p><h2>Room for what<br>matters.</h2></div>
            <div class="welcome-steps">
                <div><span>01</span><h3>Find your place</h3><p>Explore campus facilities and choose a space for your activity.</p></div>
                <div><span>02</span><h3>Make your booking</h3><p>Choose a time, submit your request, and follow its status.</p></div>
                <div><span>03</span><h3>Keep spaces working</h3><p>Report a problem and track progress when a facility needs attention.</p></div>
            </div>
        </section>
    </main>
    <footer class="welcome-footer"><strong>ruang.</strong><span>Find it. Book it. Use it.</span><span>Made for campus life.</span></footer>
</body>
</html>
