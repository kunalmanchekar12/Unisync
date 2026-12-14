
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniSync - Smart Academic Ecosystem</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }

        .container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .welcome-card {
            background: white;
            padding: 45px 30px;
            border-radius: 16px;
            text-align: center;
            max-width: 550px;
            width: 100%;
            box-shadow: 0 8px 30px rgba(0,0,0,0.08);
        }

        h1 {
            color: #2563eb;
            font-size: 38px;
            margin-bottom: 10px;
        }

        p {
            color: #64748b;
            line-height: 1.6;
        }

        .tagline {
            font-weight: bold;
            color: #334155;
        }

        .status {
            display: inline-block;
            background: #dcfce7;
            color: #166534;
            padding: 10px 16px;
            border-radius: 20px;
            margin-top: 15px;
        }
    </style>
</head>

<body>

<div class="container">
    <div class="welcome-card">

        <h1>UniSync</h1>

        <p class="tagline">
            Smart Academic Ecosystem
        </p>

        <p>
            One Platform. Every Academic Activity.
            Smarter Campus.
        </p>

        <div class="status">
            Project Successfully Started!
        </div>

        <p>
            <?php
                echo "Welcome to UniSync!";
            ?>
        </p>

    </div>
</div>

</body>
</html>
