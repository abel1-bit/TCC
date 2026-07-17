
    $email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $senha = md5(trim($_POST['senha'] ?? ''));