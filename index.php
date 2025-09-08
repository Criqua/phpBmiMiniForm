<?php
declare(strict_types=1); // Se aplica el modo estricto para los tipos de datos

// Se detecta si el método del formulario es POST
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

// Si es POST, se procesan los datos
if ($isPost) {
    $name   = trim((string)($_POST['name'] ?? ''));
    $age    = filter_var($_POST['age'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 2, 'max_range' => 150]]);
    $weight = filter_var($_POST['weight'] ?? null, FILTER_VALIDATE_FLOAT);
    $height = filter_var($_POST['height'] ?? null, FILTER_VALIDATE_FLOAT);

    // Se inicializa un arreglo para los errores a mostrar
    $errors = [];

    if ($name === '' || mb_strlen($name) > 50)                $errors[] = 'Ingresa un nombre válido (máx. 50 caracteres).';
    if ($age === false)                                       $errors[] = 'Ingresa una edad válida (entre 2 y 150).';
    if ($weight === false || $weight <= 0 || $weight > 500)   $errors[] = 'Ingresa un peso en kg válido (0 < peso ≤ 500).';
    if ($height === false || $height < 0.5 || $height > 2.5)  $errors[] = 'Ingresa una estatura válida en metros (0.5 ≤ estatura ≤ 2.5).';

    // Si hay errores, se preparan para mostrarse
    if (!empty($errors)) {
        // Si la petición es AJAX, se responde en JSON y se termina la ejecución; si no, se continúa para mostrar los errores en el HTML
        if (isset($_POST['ajax'])) {
            http_response_code(422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'errors' => $errors], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $formErrors = $errors;
    } else {
        $bmi = round($weight / pow($height, 2), 2);

        // Fuente: https://www.cdc.gov/healthyweight/spanish/assessing/bmi/adult_bmi/index.html
        if ($bmi < 18.5) { 
            $category = 'Bajo peso'; $tone = 'neutral'; $icon = 'fa-circle-info'; 
        } elseif ($bmi <= 24.9) { 
            $category = 'Peso normal'; $tone = 'positive'; $icon = 'fa-circle-check'; 
        } elseif ($bmi <= 29.9) { 
            $category = 'Sobrepeso'; $tone = 'warning'; $icon = 'fa-triangle-exclamation'; 
        } else { 
            $category = 'Obesidad'; $tone = 'danger'; $icon = 'fa-circle-exclamation'; 
        }

        // Rango de peso saludable
        $minimum = round(18.5 * pow($height, 2), 2);
        $maximum = round(24.9 * pow($height, 2), 2);

        $result = [
            'name'     => $name,
            'age'      => $age,
            'weight'   => (float)$weight,
            'height'   => (float)$height,
            'bmi'      => (float)$bmi,
            'category' => $category,
            'tone'     => $tone,
            'icon'     => $icon,
            'range'    => ['min' => (float)$minimum, 'max' => (float)$maximum],
        ];

        // Se responde en JSON si es una petición AJAX
        if (isset($_POST['ajax'])) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true, 'data' => $result], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
}

function h(?string $s): string { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Calculadora de IMC</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/2af02d949f.js" crossorigin="anonymous"></script>
    <style>
        body{
            font-family:'Outfit',system-ui;
            background:#f3f4f6;
            color:#111827;
            margin:0;
            padding:20px;
            min-height:90vh;
            display:flex;
            align-items:center;
            justify-content:center
        }

        .container{
            max-width:600px;
            margin:0 auto
        }

        form{
            background:#fff;
            border-radius:8px;
            box-shadow:0 2px 10px rgba(0,0,0,.1);
            padding:20px

        }
        h1{
            text-align:center;
            margin:0 0 20px
        }

        .grid{
            display:grid;
            grid-template-columns:1fr 1fr;
            gap:15px
        }
        .field{
            display:flex;
            flex-direction:column
        }
        label{
            margin-bottom:5px;
            font-weight:600
        }
        input[type="text"],input[type="number"]{
            padding:10px;
            border:1px solid #ccc;
            border-radius:4px;
            font-size:1em
        }
        input:focus{
            border-color:#2563eb;
            outline:none;
            box-shadow:0 0 0 2px rgba(37,99,235,.3)
        }
        .btn{background:#2563eb;
            color:#fff;
            border:0;
            padding:10px 15px;
            border-radius:4px;
            font-size:1em;
            cursor:pointer;
            margin-top:15px;
            width:100%
        }
        .btn:hover{ background:#1e40af}
        .result{ margin-top:20px }

        /* Comp. para resultado/errores */
        .error-msg{
            display:none; 
            align-items:center; 
            gap:10px;
            font-size:0.95em; 
            margin-top:12px; padding:10px 12px; border-radius:8px; border:1px solid;
        }
        .error-msg.active{display:flex}
        .error-msg i{font-size:1.1em}

        .error-msg.neutral  { color:#1e3a8a; background:#dbeafe; border-color:#93c5fd; }
        .error-msg.positive { color:#065f46; background:#d1fae5; border-color:#6ee7b7; }
        .error-msg.warning  { color:#92400e; background:#fef3c7; border-color:#fcd34d; }
        .error-msg.danger   { color:#991b1b; background:#fee2e2; border-color:#fecaca; }

        .error-list{ margin:0; padding-left:18px }
    </style>
</head>
<body>
    <main class="container">
        <h1>Calculadora de IMC</h1>

        <form id="bmiForm" method="POST" action="" autocomplete="off">
            <div class="grid">
                <div class="field">
                    <label for="name">Nombre</label>
                    <input id="name" type="text" name="name" maxlength="50" placeholder="Ej.: Cristian Gago" value="<?= h($_POST['name'] ?? null) ?>">
                </div>

                <div class="field">
                    <label for="age">Edad</label>
                    <input id="age" type="number" name="age" min="2" max="150" step="1" placeholder="Ej.: 30" value="<?= h(isset($_POST['age'])?(string)$_POST['age']:null) ?>">
                </div>

                <div class="field">
                    <label for="weight">Peso (kg)</label>
                    <input id="weight" type="number" name="weight" min="0.1" max="500" step="0.1" placeholder="Ej.: 70.5" value="<?= h(isset($_POST['weight'])?(string)$_POST['weight']:null) ?>">
                </div>

                <div class="field">
                    <label for="height">Estatura (m)</label>
                    <input id="height" type="number" name="height" min="0.5" max="2.5" step="0.01" placeholder="Ej.: 1.75" value="<?= h(isset($_POST['height'])?(string)$_POST['height']:null) ?>">
                </div>
            </div>

            <button class="btn" type="submit" id="calculateBtn">Calcular IMC</button>
        </form>

        <section id="resultSection" class="result" aria-live="polite" aria-atomic="true">
            <?php if (!empty($formErrors ?? null)): ?>
            <div class="error-msg danger active">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>
                <strong>Corrige los siguientes errores:</strong>
                <ul class="error-list">
                    <?php foreach ($formErrors as $msg): ?>
                    <li><?= h($msg) ?></li>
                    <?php endforeach; ?>
                </ul>
                </span>
            </div>
            <?php elseif ($isPost && !empty($result ?? null)): ?>
            <div class="error-msg <?= h($result['tone']) ?> active">
                <i class="fa-solid <?= h($result['icon']) ?>"></i>
                <span>
                    ¡Hola, <?= h($result['name']) ?>! Tu IMC es <strong><?= h((string)$result['bmi']) ?></strong> — <strong><?= h($result['category']) ?></strong>.
                    <br>Para <?= h((string)$result['height']) ?> m, tu rango de peso saludable es <strong><?= h((string)$result['range']['min']) ?> – <?= h((string)$result['range']['max']) ?> kg</strong>.
                </span>
            </div>
            <?php endif; ?>
        </section>
    </main>

    <script>
    (() => {
        const form = document.getElementById('bmiForm');
        const resultSection = document.getElementById('resultSection');

        const escapeHTML = s => (s ?? '')
            .replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;')
            .replace(/'/g,'&#39;');

        // Función que renderiza el resultado del IMC dentro del contenedor resultSection del HTML
        function renderResult(d){
            const tones = { neutral:'fa-circle-info', positive:'fa-circle-check', warning:'fa-triangle-exclamation', danger:'fa-circle-exclamation' };
            const icon = tones[d.tone] || tones.neutral; // Ícono según el tono (positivo, neutral, etc.)

            resultSection.innerHTML = `
            <div class="error-msg ${d.tone} active">
                <i class="fa-solid ${icon}"></i>
                <span>
                ¡Hola, ${escapeHTML(d.name)}! Tu IMC es <strong>${d.bmi}</strong> — <strong>${escapeHTML(d.category)}</strong>.
                <br>Para ${d.height} m, tu rango de peso saludable es <strong>${d.range.min} – ${d.range.max} kg</strong>.
                </span>
            </div>`;
            resultSection.scrollIntoView({ behavior: 'smooth', block: 'start' }); // Aplica un desplazamiento suave al resultado
        }

        // Función que renderiza los errores dentro del contenedor resultSection del HTML
        function renderErrors(errors){
            const items = (errors || []).map(e => `<li>${escapeHTML(String(e))}</li>`).join('');
            resultSection.innerHTML = `
            <div class="error-msg danger active">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span>
                <strong>Corrige los siguientes errores:</strong>
                <ul class="error-list">${items}</ul>
                </span>
            </div>`;
            resultSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        form.addEventListener('submit', async (e) => {
            e.preventDefault(); // Previene el envío automático del formulario

            if (!form.checkValidity()) { form.reportValidity(); return; } // Verifica la validez del formulario HTML5

            // Se preparan los datos del formulario para enviarlos por AJAX
            const fd = new FormData(form);
            fd.set('ajax','1');

            // Se envía la petición AJAX al servidor, si responde, se procesa el resultado almacenado en json
            try {
                const res = await fetch(location.href, { method: 'POST', body: fd });
                const json = await res.json();
                
                if (json.success) {
                    renderResult(json.data); // Si la respuesta es exitosa, se muestra el resultado
                } else {
                    renderErrors(json.errors || ['Ocurrió un error inesperado.']); // Si no, se muestran los errores
                }
            } catch { // Si no, significa que ocurrió un error de AJAX (e.g. no se pudo contactar al servidor)
                renderErrors(['No se pudo contactar al servidor.']);
            }
        });
    })();
    </script>
</body>
</html>
