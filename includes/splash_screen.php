<?php
// Determine which logo to show based on $splash_type ('school' or 'schoolos')
if (!isset($splash_type)) {
    $splash_type = 'schoolos';
}

$logo_url = '/schoolos/assets/images/schoolos-logo.png'; // Default SchoolOS logo
$logo_class = 'h-32 object-contain'; // Default class for SchoolOS logo

if ($splash_type === 'school') {
    if (!empty($_SESSION['school_logo'])) {
        $logo_url = '/schoolos/uploads/logos/' . htmlspecialchars($_SESSION['school_logo']);
        $logo_class = 'h-24 w-24 object-cover rounded-xl'; // Class for school logos
    } else {
        // Fallback to SchoolOS logo if school logo is not set
        $logo_url = '/schoolos/assets/images/schoolos-logo.png';
        $logo_class = 'h-32 object-contain';
    }
}
?>

<style>
/* Splash Screen Styles */
#app-splash-screen {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background-color: #f8fafc;
    z-index: 999999;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    align-items: center;
    padding: 3rem 1.5rem;
    transition: opacity 0.6s ease-out, visibility 0.6s ease-out;
}

.splash-center {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    width: 100%;
}

.splash-logo-container {
    background: #ffffff;
    padding: 1.5rem;
    border-radius: 1rem;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
    margin-bottom: 2rem;
    display: flex;
    justify-content: center;
    align-items: center;
    min-width: 160px;
    min-height: 160px;
}

.splash-tagline {
    color: #4b5563;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    margin-bottom: 3rem;
    text-align: center;
}

.spinner {
   position: relative;
   width: 9px;
   height: 9px;
   margin-bottom: 2rem;
}

.spinner div {
   position: absolute;
   width: 50%;
   height: 150%;
   background: var(--theme-color, #474bff);
   transform: rotate(calc(var(--rotation) * 1deg)) translate(0, calc(var(--translation) * 1%));
   animation: spinner-fzua35 1s calc(var(--delay) * 1s) infinite ease;
   border-radius: 50px;
}

.spinner div:nth-child(1) { --delay: 0.1; --rotation: 36; --translation: 150; }
.spinner div:nth-child(2) { --delay: 0.2; --rotation: 72; --translation: 150; }
.spinner div:nth-child(3) { --delay: 0.3; --rotation: 108; --translation: 150; }
.spinner div:nth-child(4) { --delay: 0.4; --rotation: 144; --translation: 150; }
.spinner div:nth-child(5) { --delay: 0.5; --rotation: 180; --translation: 150; }
.spinner div:nth-child(6) { --delay: 0.6; --rotation: 216; --translation: 150; }
.spinner div:nth-child(7) { --delay: 0.7; --rotation: 252; --translation: 150; }
.spinner div:nth-child(8) { --delay: 0.8; --rotation: 288; --translation: 150; }
.spinner div:nth-child(9) { --delay: 0.9; --rotation: 324; --translation: 150; }
.spinner div:nth-child(10) { --delay: 1; --rotation: 360; --translation: 150; }

@keyframes spinner-fzua35 {
   0%, 10%, 20%, 30%, 50%, 60%, 70%, 80%, 90%, 100% {
      transform: rotate(calc(var(--rotation) * 1deg)) translate(0, calc(var(--translation) * 1%));
   }
   50% {
      transform: rotate(calc(var(--rotation) * 1deg)) translate(0, calc(var(--translation) * 1.5%));
   }
}

.splash-loading-text {
    color: #6b7280;
    font-size: 0.75rem;
    font-weight: 500;
}

.splash-footer {
    color: #9ca3af;
    font-size: 0.7rem;
    font-weight: 600;
}

.splash-hidden {
    opacity: 0;
    visibility: hidden;
}
</style>

<div id="app-splash-screen">
    <div class="splash-center">
        <div class="splash-logo-container">
            <img src="<?php echo $logo_url; ?>" alt="Logo" class="<?php echo $logo_class; ?>">
        </div>
        
        <div class="splash-tagline">
            SMART SCHOOL. SMART FUTURE.
        </div>
        
        <div class="spinner">
          <div></div>   
          <div></div>    
          <div></div>    
          <div></div>    
          <div></div>    
          <div></div>    
          <div></div>    
          <div></div>    
          <div></div>    
          <div></div>    
        </div>
        
        <div class="splash-loading-text">
            Loading modules...
        </div>
    </div>
    
    <div class="splash-footer">
        Enterprise Edition v4.2.0
    </div>
</div>

<script>
    // Hide splash screen after window loads + minimum delay (e.g., 1.5s for visual effect)
    document.addEventListener("DOMContentLoaded", function() {
        const splashScreen = document.getElementById('app-splash-screen');
        if (splashScreen) {
            // Guarantee a minimum display time for the splash screen
            setTimeout(() => {
                // Also wait for window.onload if it hasn't fired yet
                if (document.readyState === 'complete') {
                    hideSplashScreen();
                } else {
                    window.addEventListener('load', hideSplashScreen);
                }
            }, 1500); 
        }
        
        function hideSplashScreen() {
            splashScreen.classList.add('splash-hidden');
            setTimeout(() => {
                splashScreen.style.display = 'none';
            }, 600); // Wait for transition to finish
        }
    });
</script>
