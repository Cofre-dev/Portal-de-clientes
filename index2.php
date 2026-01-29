<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal de Clientes - ARA & Bustamante</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1a365d;
            --primary-hover: #2d4a68;
            --secondary: #d4af37;
            --secondary-hover: #b8941f;
            --accent: #2c5282;
            --text-primary: #2d3748;
            --text-secondary: #4a5568;
            --bg-primary: #f8fafc;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
            position: relative;
        }

        .background-animation {
            position: absolute;
            width: 100%;
            height: 100%;
            overflow: hidden;
            opacity: 0.3;
        }

        .circle {
            position: absolute;
            border-radius: 50%;
            background: rgba(212, 175, 55, 0.2);
            animation: float 20s infinite;
        }

        .circle:nth-child(1) {
            width: 150px;
            height: 150px;
            top: 10%;
            left: 20%;
            animation-delay: 0s;
        }

        .circle:nth-child(2) {
            width: 200px;
            height: 200px;
            top: 60%;
            left: 70%;
            animation-delay: 3s;
        }

        .circle:nth-child(3) {
            width: 100px;
            height: 100px;
            top: 30%;
            left: 80%;
            animation-delay: 6s;
        }

        .circle:nth-child(4) {
            width: 120px;
            height: 120px;
            top: 70%;
            left: 15%;
            animation-delay: 9s;
        }

        .circle:nth-child(5) {
            width: 80px;
            height: 80px;
            top: 50%;
            left: 50%;
            animation-delay: 12s;
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0) translateX(0) scale(1);
                opacity: 0.2;
            }
            25% {
                transform: translateY(-30px) translateX(30px) scale(1.1);
                opacity: 0.3;
            }
            50% {
                transform: translateY(-60px) translateX(-20px) scale(1);
                opacity: 0.2;
            }
            75% {
                transform: translateY(-30px) translateX(-40px) scale(1.1);
                opacity: 0.3;
            }
        }

        .container {
            position: relative;
            z-index: 10;
            text-align: center;
            padding: 60px 40px;
            background: rgba(255, 255, 255, 0.98);
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 700px;
            width: 90%;
            animation: fadeInUp 1s ease-out;
            backdrop-filter: blur(10px);
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logo-container {
            margin-bottom: 30px;
        }

        .logo {
            width: 100px;
            height: 100px;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, var(--secondary) 0%, var(--secondary-hover) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 30px rgba(212, 175, 55, 0.3);
            animation: pulse 3s infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
                box-shadow: 0 10px 30px rgba(212, 175, 55, 0.3);
            }
            50% {
                transform: scale(1.05);
                box-shadow: 0 15px 40px rgba(212, 175, 55, 0.5);
            }
        }

        .logo i {
            font-size: 3rem;
            color: white;
        }

        .brand-name {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 5px;
            letter-spacing: 0.5px;
        }

        .brand-subtitle {
            font-size: 0.95rem;
            color: var(--text-secondary);
            font-weight: 400;
            margin-bottom: 40px;
        }

        h1 {
            color: var(--primary);
            font-size: 2.8rem;
            margin-bottom: 20px;
            font-weight: 700;
            line-height: 1.2;
        }

        .highlight {
            background: linear-gradient(135deg, var(--secondary) 0%, var(--secondary-hover) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        p {
            color: var(--text-secondary);
            font-size: 1.15rem;
            margin-bottom: 35px;
            line-height: 1.7;
            font-weight: 400;
        }

        .features {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin: 40px 0;
            flex-wrap: wrap;
        }

        .feature {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }

        .feature-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.3rem;
            box-shadow: 0 5px 15px rgba(26, 54, 93, 0.2);
        }

        .feature-text {
            font-size: 0.85rem;
            color: var(--text-secondary);
            font-weight: 500;
        }

        .loader {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-top: 40px;
        }

        .dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--secondary) 0%, var(--secondary-hover) 100%);
            animation: bounce 1.4s infinite ease-in-out both;
            box-shadow: 0 3px 8px rgba(212, 175, 55, 0.3);
        }

        .dot:nth-child(1) {
            animation-delay: -0.32s;
        }

        .dot:nth-child(2) {
            animation-delay: -0.16s;
        }

        @keyframes bounce {
            0%, 80%, 100% {
                transform: scale(0);
                opacity: 0.5;
            }
            40% {
                transform: scale(1);
                opacity: 1;
            }
        }

        .info {
            margin-top: 40px;
            padding-top: 30px;
            border-top: 2px solid #edf2f7;
            color: var(--text-secondary);
            font-size: 0.95rem;
            font-weight: 500;
        }

        .info i {
            color: var(--secondary);
            margin-right: 8px;
        }

        @media (max-width: 768px) {
            .container {
                padding: 40px 25px;
            }

            .brand-name {
                font-size: 1.4rem;
            }

            .brand-subtitle {
                font-size: 0.85rem;
            }

            h1 {
                font-size: 2rem;
            }

            p {
                font-size: 1rem;
            }

            .features {
                gap: 20px;
            }

            .logo {
                width: 80px;
                height: 80px;
            }

            .logo i {
                font-size: 2.5rem;
            }
        }

        @media (max-width: 480px) {
            h1 {
                font-size: 1.6rem;
            }

            .brand-name {
                font-size: 1.2rem;
            }

            .features {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="background-animation">
        <div class="circle"></div>
        <div class="circle"></div>
        <div class="circle"></div>
        <div class="circle"></div>
        <div class="circle"></div>
    </div>

    <div class="container">
        <div class="logo-container">
            <div class="logo">
                <i class="fas fa-calculator"></i>
            </div>
            <div class="brand-name">Ara & Bustamante Consultores</div>
            <!-- <div class="brand-subtitle">Consultores Contables y Tributarios</div> -->
        </div>

        <h1>Estamos Trabajando <span class="highlight">para Usted</span></h1>

        <p>Nuestro equipo está creando un portal para brindarle la mejor experiencia en la gestión de sus documentos y consultas. Pronto estaremos de vuelta con importantes mejoras.</p>

        <div class="features">
            <div class="feature">
                <div class="feature-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="feature-text">Seguridad</div>
            </div>
            <div class="feature">
                <div class="feature-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="feature-text">Documentos</div>
            </div>
            <div class="feature">
                <div class="feature-icon">
                    <i class="fas fa-headset"></i>
                </div>
                <div class="feature-text">Soporte 24/7</div>
            </div>
        </div>

        <div class="loader">
            <div class="dot"></div>
            <div class="dot"></div>
            <div class="dot"></div>
        </div>

        <div class="info">
            <i class="fas fa-heart"></i>
            Gracias por su paciencia y confianza
        </div>
    </div>
</body>
</html>
