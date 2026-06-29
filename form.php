<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Анкета | Лабораторная работа №4</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* [COOKIE] Стили для подсветки полей с ошибками */
        .form-group.error input,
        .form-group.error textarea,
        .form-group.error select,
        .form-group.error .radio-group {
            border: 2px solid #dc3545 !important;
            background-color: #fff5f5;
        }
        .field-error {
            color: #dc3545;
            font-size: 0.85em;
            font-weight: 500;
            display: block;
            margin-top: 4px;
            margin-bottom: 8px;
        }
        .errors {
            background: #fff5f5;
            border: 1px solid #dc3545;
            border-radius: 4px;
            padding: 12px 16px;
            margin-bottom: 20px;
        }
        .errors ul {
            margin: 0;
            padding-left: 20px;
            color: #dc3545;
        }
        .success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 4px;
            padding: 12px 16px;
            margin-bottom: 20px;
            color: #155724;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Анкета</h1>

    <?php if ($success): ?>
        <div class="success">✅ <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="errors">
            <strong>Исправьте ошибки:</strong>
            <ul>
                <?php foreach ($errors as $field => $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="index.php">
        <!-- ФИО -->
        <div class="form-group <?= isset($errors['fio']) ? 'error' : '' ?>">
            <label for="fio">ФИО *</label>
            <input type="text" id="fio" name="fio" 
                   value="<?= htmlspecialchars($form_data['fio']) ?>" 
                   required 
                   pattern="[а-яА-ЯёЁa-zA-Z\s\-]+"
                   title="Только буквы, пробелы и дефис">
            <?php if (isset($errors['fio'])): ?>
                <span class="field-error"><?= $errors['fio'] ?></span>
            <?php endif; ?>
        </div>

        <!-- Телефон -->
        <div class="form-group <?= isset($errors['phone']) ? 'error' : '' ?>">
            <label for="phone">Телефон *</label>
            <input type="tel" id="phone" name="phone" 
                   value="<?= htmlspecialchars($form_data['phone']) ?>" 
                   required
                   pattern="\+?\d{10,15}"
                   title="10-15 цифр, можно + в начале">
            <?php if (isset($errors['phone'])): ?>
                <span class="field-error"><?= $errors['phone'] ?></span>
            <?php endif; ?>
        </div>

        <!-- Email -->
        <div class="form-group <?= isset($errors['email']) ? 'error' : '' ?>">
            <label for="email">E-mail *</label>
            <input type="email" id="email" name="email" 
                   value="<?= htmlspecialchars($form_data['email']) ?>" 
                   required>
            <?php if (isset($errors['email'])): ?>
                <span class="field-error"><?= $errors['email'] ?></span>
            <?php endif; ?>
        </div>

        <!-- Дата рождения -->
        <div class="form-group <?= isset($errors['birthdate']) ? 'error' : '' ?>">
            <label for="birthdate">Дата рождения *</label>
            <input type="date" id="birthdate" name="birthdate" 
                   value="<?= htmlspecialchars($form_data['birthdate']) ?>" 
                   required>
            <?php if (isset($errors['birthdate'])): ?>
                <span class="field-error"><?= $errors['birthdate'] ?></span>
            <?php endif; ?>
        </div>

        <!-- Пол -->
        <div class="form-group <?= isset($errors['gender']) ? 'error' : '' ?>">
            <label>Пол *</label>
            <div class="radio-group">
                <label><input type="radio" name="gender" value="male" 
                       <?= $form_data['gender'] === 'male' ? 'checked' : '' ?> required> Мужской</label>
                <label><input type="radio" name="gender" value="female" 
                       <?= $form_data['gender'] === 'female' ? 'checked' : '' ?>> Женский</label>
            </div>
            <?php if (isset($errors['gender'])): ?>
                <span class="field-error"><?= $errors['gender'] ?></span>
            <?php endif; ?>
        </div>

        <!-- Языки -->
        <div class="form-group <?= isset($errors['languages']) ? 'error' : '' ?>">
            <label for="languages">Любимые языки программирования *</label>
            <select id="languages" name="languages[]" multiple size="6" required>
                <?php foreach ($languages_from_db as $lang): ?>
                    <option value="<?= htmlspecialchars($lang) ?>" 
                            <?= in_array($lang, $form_data['languages']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($lang) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['languages'])): ?>
                <span class="field-error"><?= $errors['languages'] ?></span>
            <?php endif; ?>
        </div>

        <!-- Биография -->
        <div class="form-group <?= isset($errors['bio']) ? 'error' : '' ?>">
            <label for="bio">Биография</label>
            <textarea id="bio" name="bio" rows="6" 
                      maxlength="5000"><?= htmlspecialchars($form_data['bio']) ?></textarea>
            <?php if (isset($errors['bio'])): ?>
                <span class="field-error"><?= $errors['bio'] ?></span>
            <?php endif; ?>
        </div>

        <!-- Чекбокс контракта -->
        <div class="form-group checkbox <?= isset($errors['contract']) ? 'error' : '' ?>">
            <label>
                <input type="checkbox" name="contract" value="1" 
                       <?= $form_data['contract_agreed'] ? 'checked' : '' ?>>
                Я ознакомлен(а) с контрактом *
            </label>
            <?php if (isset($errors['contract'])): ?>
                <span class="field-error"><?= $errors['contract'] ?></span>
            <?php endif; ?>
        </div>

        <button type="submit">Сохранить</button>
    </form>

        <div class="footer-links">
        <a href="view.php">Посмотреть заявки</a>
        <!-- НОВАЯ КНОПКА: Просмотр куки -->
        <a href="view_cookies.php" class="cookie-view-btn" title="Посмотреть сохранённые данные в куки">Просмотреть куки</a>
    </div>
</div>
</body>
</html>