<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Verify your account</title>
  <style>
    /* Estilos generales */
    body {
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
      margin: 0;
      padding: 20px;
      background-color: #f7f9fc;
      color: #333333;
      line-height: 1.6;
    }

    /* Contenedor principal */
    .container {
      max-width: 600px;
      margin: 20px auto;
      background-color: #ffffff;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
    }

    /* Cabecera */
    .header {
      background: linear-gradient(135deg, #4285f4, #3367d6);
      padding: 35px 30px;
      text-align: center;
      position: relative;
      overflow: hidden;
    }

    .header::before {
      content: "";
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: repeating-linear-gradient(45deg,
          rgba(255, 255, 255, 0.05),
          rgba(255, 255, 255, 0.05) 10px,
          rgba(255, 255, 255, 0) 10px,
          rgba(255, 255, 255, 0) 20px);
    }

    .logo {
      width: 250px;
      height: auto;
      margin-bottom: 15px;
      filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.1));
    }

    .header h1 {
      color: #ffffff;
      margin: 0;
      font-size: 28px;
      font-weight: 600;
      letter-spacing: 0.5px;
      text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
    }

    /* Contenido */
    .content {
      padding: 40px 35px;
    }

    .content p {
      margin-bottom: 20px;
      font-size: 16px;
      color: #505050;
    }

    .greeting {
      font-size: 18px;
      margin-bottom: 25px;
    }

    .verification-alert {
      background-color: #fff8e1;
      border-left: 4px solid #ffc107;
      padding: 18px 20px;
      margin: 30px 0;
      border-radius: 6px;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }

    .verification-alert p {
      margin: 0;
      color: #856404;
      font-size: 15px;
    }

    /* Botón */
    .button-container {
      text-align: center;
      margin: 35px 0;
    }

    .button {
      display: inline-block;
      background: linear-gradient(to right, #4285f4, #5e97f6);
      color: #ffffff;
      text-decoration: none;
      padding: 14px 36px;
      border-radius: 50px;
      font-weight: 600;
      font-size: 16px;
      transition: all 0.3s ease;
      box-shadow: 0 4px 10px rgba(66, 133, 244, 0.3);
    }

    .button:hover {
      background: linear-gradient(to right, #3367d6, #4285f4);
      transform: translateY(-2px);
      box-shadow: 0 6px 12px rgba(66, 133, 244, 0.4);
    }

    /* Información adicional */
    .info {
      background-color: #f5f8fb;
      padding: 25px 35px;
      font-size: 14px;
      color: #6b7c93;
      border-top: 1px solid #e6ebf5;
    }

    .info p {
      margin: 8px 0;
    }

    /* Pie de página */
    .footer {
      text-align: center;
      padding: 25px;
      font-size: 13px;
      color: #9e9e9e;
      background-color: #fafafa;
      border-top: 1px solid #eeeeee;
    }

    .social-links {
      margin: 15px 0;
    }

    .social-icon {
      display: inline-block;
      width: 32px;
      height: 32px;
      background-color: #f0f2f5;
      border-radius: 50%;
      margin: 0 8px;
      line-height: 32px;
      text-align: center;
      color: #757575;
      text-decoration: none;
      transition: all 0.2s ease;
    }

    .social-icon:hover {
      background-color: #e0e0e0;
      transform: scale(1.1);
    }

    .copyright {
      color: #9e9e9e;
      font-size: 12px;
      margin-top: 15px;
    }

    /* Responsive */
    @media only screen and (max-width: 600px) {
      body {
        padding: 10px;
      }

      .container {
        margin: 10px auto;
        width: 100%;
        border-radius: 8px;
      }

      .header {
        padding: 25px 20px;
      }

      .content {
        padding: 30px 25px;
      }

      .info {
        padding: 20px 25px;
      }

      .button {
        display: block;
        margin: 0 auto;
        padding: 12px 0;
        width: 80%;
      }
    }
  </style>
</head>

<body>
  <div class="container">
    <div class="header">
      <img src="{{ asset('images/Logo-1.png') }}" alt="HSO TRADE.COM" class="logo" />
      <h1>Verify your account</h1>
    </div>

    <div class="content">
      <p class="greeting">Hi <strong>{{ $user->name }}</strong>,</p>

      <p>
        Thank you for registering with HSO Petroleum Services. To complete the
        creation of your account and access all our services, we need to
        verify your email address.
      </p>

      <div class="verification-alert">
        <p>
          <strong>⏱️ Important:</strong> For security reasons, this
          verification link will expire in <strong>24 hours</strong>.
        </p>
      </div>

      <div class="button-container">
        <a href="{{ $verificationUrl }}" target="_blank" class="button">Verify my account</a>
      </div>

      <p>
        If you did not request this verification or have any questions, please
        ignore this email or contact our support team.
      </p>
    </div>

    <div class="info">
      <p>
        This is an automated message, please do not reply to this email. For
        assistance, contact our support team.
      </p>
    </div>

    <div class="footer">
      <p class="copyright">
        Copyright © 2025 HSO Petroleum Services Co. All rights reserved.
      </p>
    </div>
  </div>
</body>

</html>