<!DOCTYPE html>
<html>

<head>
  <title>closing window...</title>
  <script>
    // Primero preparar los datos en PHP
    <?php
    $authData = [
      'type' => 'microsoft-auth',
      'status' => $status,
    ];

    if ($status === 'success') {
      $authData['token'] = $token;
      $authData['user'] = $user;
    } else {
      $authData['error'] = $error;
    }
    ?>

    // Luego pasar a JS correctamente
    const authData = JSON.parse('@json($authData)'.replace(/&quot;/g, '"'));

    window.opener.postMessage(authData, window.location.origin);
    setTimeout(() => window.close(), 100);
  </script>
</head>

<body>
  <p>Please wait, closing window...</p>
</body>

</html>