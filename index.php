<?php
session_start();

$jsonFile = 'profile.json';

// Load data helper
function loadData($file) {
    if (!file_exists($file)) {
        return ['name' => 'Viktor Horák', 'interests' => []];
    }
    $content = file_get_contents($file);
    return json_decode($content, true);
}

// Save data helper
function saveData($file, $data) {
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// 1. POST Logic (PRG Pattern)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = loadData($jsonFile);
    $action = $_POST['action'] ?? '';
    $message = '';
    $status = 'success';

    if ($action === 'add') {
        $newInterest = trim($_POST['interest'] ?? '');
        
        if (empty($newInterest)) {
            $message = "Pole nesmí být prázdné.";
            $status = 'error';
        } else {
            $exists = false;
            foreach ($data['interests'] as $item) {
                if (mb_strtolower($item) === mb_strtolower($newInterest)) {
                    $exists = true;
                    break;
                }
            }

            if ($exists) {
                $message = "Tento zájem už existuje.";
                $status = 'error';
            } else {
                $data['interests'][] = $newInterest;
                saveData($jsonFile, $data);
                $message = "Zájem byl úspěšně přidán.";
            }
        }
    } 
    elseif ($action === 'delete') {
        $index = $_POST['index'] ?? -1;
        if (isset($data['interests'][$index])) {
            unset($data['interests'][$index]);
            $data['interests'] = array_values($data['interests']); // Reset indices
            saveData($jsonFile, $data);
            $message = "Zájem byl odstraněn.";
        }
    }
    elseif ($action === 'edit') {
        $index = $_POST['index'] ?? -1;
        $newValue = trim($_POST['new_value'] ?? '');
        
        if (empty($newValue)) {
            $message = "Pole nesmí být prázdné.";
            $status = 'error';
        } elseif (isset($data['interests'][$index])) {
            $exists = false;
            foreach ($data['interests'] as $i => $item) {
                if ($i != $index && mb_strtolower($item) === mb_strtolower($newValue)) {
                    $exists = true;
                    break;
                }
            }

            if ($exists) {
                $message = "Tento zájem už existuje.";
                $status = 'error';
            } else {
                $data['interests'][$index] = $newValue;
                saveData($jsonFile, $data);
                $message = "Zájem byl upraven.";
            }
        }
    }

    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_status'] = $status;
    header("Location: index.php");
    exit;
}

// 2. Initializing data for view
$profile = loadData($jsonFile);
$flashMessage = $_SESSION['flash_message'] ?? '';
$flashStatus = $_SESSION['flash_status'] ?? '';
unset($_SESSION['flash_message'], $_SESSION['flash_status']);
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Správa zájmů - IT Profil 5.0</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>Správa zájmů</h1>

            <?php if ($flashMessage): ?>
                <div class="alert alert-<?php echo $flashStatus; ?>">
                    <?php echo htmlspecialchars($flashMessage); ?>
                </div>
            <?php endif; ?>

            <form action="index.php" method="POST" class="add-form">
                <input type="hidden" name="action" value="add">
                <input type="text" name="interest" placeholder="Zadejte nový zájem..." required>
                <button type="submit" class="btn btn-primary">Přidat</button>
            </form>

            <ul class="interest-list">
                <?php foreach ($profile['interests'] as $index => $interest): ?>
                    <li class="interest-item-container">
                        <div class="interest-item" id="item-<?php echo $index; ?>">
                            <span class="interest-text"><?php echo htmlspecialchars($interest); ?></span>
                            <div class="actions">
                                <button class="btn btn-edit" onclick="toggleEdit(<?php echo $index; ?>)">Upravit</button>
                                <form action="index.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="index" value="<?php echo $index; ?>">
                                    <button type="submit" class="btn btn-danger">Smazat</button>
                                </form>
                            </div>
                        </div>
                        
                        <!-- Edit Form -->
                        <div class="edit-mode hidden" id="edit-<?php echo $index; ?>">
                            <form action="index.php" method="POST" class="edit-form">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="index" value="<?php echo $index; ?>">
                                <input type="text" name="new_value" value="<?php echo htmlspecialchars($interest); ?>" required>
                                <button type="submit" class="btn btn-primary">Uložit</button>
                                <button type="button" class="btn btn-secondary" onclick="toggleEdit(<?php echo $index; ?>)">Zrušit</button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <script>
        function toggleEdit(index) {
            const displayItem = document.getElementById('item-' + index);
            const editMode = document.getElementById('edit-' + index);
            
            if (editMode.classList.contains('hidden')) {
                editMode.classList.remove('hidden');
                displayItem.classList.add('hidden');
            } else {
                editMode.classList.add('hidden');
                displayItem.classList.remove('hidden');
            }
        }
    </script>
</body>
</html>

