<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GASAFE - Smart Safety & Innovation</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 50%, #1e3c72 100%);
            height: 100vh;
            overflow: hidden;
            position: relative;
        }
        /* Animated background particles */
        .particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 1;
        }
        .particle {
            position: absolute;
            background: rgba(0, 212, 255, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }
        .particle:nth-child(1) { width: 80px; height: 80px; left: 10%; animation-delay: 0s; }
        .particle:nth-child(2) { width: 120px; height: 120px; left: 20%; animation-delay: 1s; }
        .particle:nth-child(3) { width: 60px; height: 60px; left: 70%; animation-delay: 2s; }
        .particle:nth-child(4) { width: 100px; height: 100px; left: 80%; animation-delay: 3s; }
        .particle:nth-child(5) { width: 40px; height: 40px; left: 50%; animation-delay: 4s; }
        @keyframes float {
            0%, 100% { transform: translateY(100vh) rotate(0deg); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-100px) rotate(360deg); opacity: 0; }
        }
        .splash-container {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            height: 100vh;
            position: relative;
            z-index: 2;
            text-align: center;
        }
        .logo-container {
            margin-bottom: 30px;
            animation: logoAppear 6s ease-out;
        }
        .logo {
            width: 200px;
            height: 200px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 212, 255, 0.3);
            transition: transform 0.3s ease;
            animation: pulse 2s ease-in-out infinite;
        }
        @keyframes logoAppear {
            0% {
                opacity: 0;
                transform: scale(0.5) rotate(-180deg);
            }
            100% {
                opacity: 1;
                transform: scale(1) rotate(0deg);
            }
        }
        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
                box-shadow: 0 20px 60px rgba(0, 212, 255, 0.3);
            }
            50% {
                transform: scale(1.05);
                box-shadow: 0 25px 80px rgba(0, 212, 255, 0.5);
            }
        }
        .welcome-text {
            color: white;
            margin-bottom: 20px;
            animation: textSlideUp 2.5s ease-out;
        }
        .welcome-text h1 {
            font-size: 3.5em;
            font-weight: 700;
            margin-bottom: 10px;
            background: linear-gradient(45deg, #00D4FF, #FF6B35);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }
        .welcome-text h2 {
            font-size: 1.8em;
            font-weight: 300;
            margin-bottom: 15px;
            opacity: 0.9;
        }
        .tagline {
            font-size: 1.2em;
            opacity: 0.8;
            font-style: italic;
            margin-bottom: 30px;
        }
        @keyframes textSlideUp {
            0% {
                opacity: 0;
                transform: translateY(50px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .loading-container {
            margin-top: 40px;
            animation: loadingAppear 3s ease-out;
        }
        .loading-text {
            color: white;
            font-size: 1.1em;
            margin-bottom: 20px;
            opacity: 0.8;
        }
        .loading-bar {
            width: 300px;
            height: 4px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 2px;
            overflow: hidden;
            position: relative;
        }
        .loading-progress {
            height: 100%;
            background: linear-gradient(90deg, #00D4FF, #FF6B35);
            border-radius: 2px;
            animation: loading 3s ease-in-out;
            box-shadow: 0 0 10px rgba(0, 212, 255, 0.5);
        }
        @keyframes loading {
            0% { width: 0%; }
            100% { width: 100%; }
        }
        @keyframes loadingAppear {
            0% {
                opacity: 0;
                transform: translateY(30px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .features {
            position: absolute;
            bottom: 50px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 40px;
            animation: featuresSlideUp 3.5s ease-out;
        }
        .feature {
            text-align: center;
            color: white;
            opacity: 0.7;
        }
        .feature-icon {
            font-size: 2em;
            margin-bottom: 8px;
        }
        .feature-text {
            font-size: 0.9em;
        }
        @keyframes featuresSlideUp {
            0% {
                opacity: 0;
                transform: translateX(-50%) translateY(50px);}
            100% {
                opacity: 1;
                transform: translateX(-50%) translateY(0);}
        }
        /* Responsive design */
        @media (max-width: 768px) {
            .welcome-text h1 {
                font-size: 2.5em;
            }
            .welcome-text h2 {
                font-size: 1.4em;
            }
            .tagline {
                font-size: 1em;
            }
            .logo {
                width: 150px;
                height: 150px;
            }
            .loading-bar {
                width: 250px;
            }
            .features {
                flex-direction: column;
                gap: 20px;
                bottom: 30px;
            }
        }
        /* Fade out animation */
        .fade-out {
            animation: fadeOut 1s ease-in-out forwards;
        }
        @keyframes fadeOut {
            0% {
                opacity: 1;
                transform: scale(1);
            }
            100% {
                opacity: 0;
                transform: scale(0.95);
            }
        }
    </style>
</head>
<body>
    <div class="particles">
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
    </div>
    <div class="splash-container" id="splashContainer">
        <div class="logo-container">
            <img src="assets/images/1.jpg" alt="GASAFE Logo" class="logo">
        </div>       
        <div class="welcome-text">
            <h1>GASAFE</h1>
            <h2>مرحباً بك في المستقبل الآمن</h2>
            <div class="tagline">Smart Safety & Innovation</div>
        </div>       
        <div class="loading-container">
            <div class="loading-text">جاري التحميل...</div>
            <div class="loading-bar">
                <div class="loading-progress"></div>
            </div>
        </div>       
        <div class="features">
            <div class="feature">
                <div class="feature-icon">🛡️</div>
                <div class="feature-text">حماية ذكية</div>
            </div>
            <div class="feature">
                <div class="feature-icon">📱</div>
                <div class="feature-text">تحكم عن بُعد</div>
            </div>
            <div class="feature">
                <div class="feature-icon">⚡</div>
                <div class="feature-text">استجابة فورية</div>
            </div>
            <div class="feature">
                <div class="feature-icon">🔔</div>
                <div class="feature-text">تنبيهات ذكية</div>
            </div>
        </div>
    </div>   
    <script>
        // Auto redirect after 4 seconds
        setTimeout(function() {
            document.getElementById('splashContainer').classList.add('fade-out'); 
            setTimeout(function() {
                window.location.href = 'index.php';
            }, 1000);
        }, 4000);
        // Skip splash on click/touch
        document.addEventListener('click', function() {
            document.getElementById('splashContainer').classList.add('fade-out');           
            setTimeout(function() {
                window.location.href = 'index.php';
            }, 500);
        });       
        // Prevent right-click context menu
        document.addEventListener('contextmenu', function(e) {
            e.preventDefault();
        });        
        // Add some interactive particles on mouse move
        document.addEventListener('mousemove', function(e) {
            if (Math.random() > 0.95) {
                createInteractiveParticle(e.clientX, e.clientY); }
        });
        
        function createInteractiveParticle(x, y) {
            const particle = document.createElement('div');
            particle.style.position = 'absolute';
            particle.style.left = x + 'px';
            particle.style.top = y + 'px';
            particle.style.width = '4px';
            particle.style.height = '4px';
            particle.style.background = 'rgba(0, 212, 255, 0.8)';
            particle.style.borderRadius = '50%';
            particle.style.pointerEvents = 'none';
            particle.style.zIndex = '10';
            particle.style.animation = 'particleFade 2s ease-out forwards';
            document.body.appendChild(particle);           
            setTimeout(() => {
                document.body.removeChild(particle);
            }, 2000); }
        // Add CSS for interactive particles
        const style = document.createElement('style');
        style.textContent = `
            @keyframes particleFade {
                0% {
                    opacity: 1;
                    transform: scale(1);
                }
                100% {
                    opacity: 0;
                    transform: scale(0) translateY(-50px);
                } } `;
        document.head.appendChild(style);
    </script>
</body>
</html>