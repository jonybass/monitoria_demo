<?php 
function mostrarMensagem($mensagem) {
    echo <<<HTML
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Mensagem</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f8f8;
            display: flex;
            height: 100vh;
            justify-content: center;
            align-items: center;
            margin: 0;
        }
        .mensagem {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 0 12px rgba(0,0,0,0.2);
            text-align: center;
        }
        .mensagem p {
            font-size: 18px;
            margin-bottom: 20px;
            color: #c00;
        }
        .mensagem a {
            text-decoration: none;
            background: #006400;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            font-weight: bold;
        }
        .mensagem a:hover {
            background: #008000;
        }
    </style>
</head>
<body>
    <div class="mensagem">
        <p>{$mensagem}</p>
    </div>
</body>
</html>
HTML;
}
?>
