<?php
/**
 * Shared student form fields, used by new.php and edit.php so the markup
 * and error handling stay in one place.
 * Expects: $values (array), $errors (array of field => message).
 */
?>
<div class="form-row">
  <div class="form-group">
    <label for="firstname">Emri <span class="req">*</span></label>
    <input type="text" id="firstname" name="firstname" class="form-control <?= isset($errors['firstname']) ? 'is-invalid' : '' ?>"
           value="<?= e($values['firstname'] ?? '') ?>" maxlength="100" required
           <?= isset($errors['firstname']) ? 'aria-invalid="true" aria-describedby="err-firstname"' : '' ?>>
    <?php if (isset($errors['firstname'])): ?>
      <p class="field-error" id="err-firstname"><?= e($errors['firstname']) ?></p>
    <?php endif; ?>
  </div>
  <div class="form-group">
    <label for="lastname">Mbiemri <span class="req">*</span></label>
    <input type="text" id="lastname" name="lastname" class="form-control <?= isset($errors['lastname']) ? 'is-invalid' : '' ?>"
           value="<?= e($values['lastname'] ?? '') ?>" maxlength="100" required
           <?= isset($errors['lastname']) ? 'aria-invalid="true" aria-describedby="err-lastname"' : '' ?>>
    <?php if (isset($errors['lastname'])): ?>
      <p class="field-error" id="err-lastname"><?= e($errors['lastname']) ?></p>
    <?php endif; ?>
  </div>
</div>

<div class="form-row">
  <div class="form-group">
    <label for="age">Mosha <span class="req">*</span></label>
    <input type="number" id="age" name="age" class="form-control <?= isset($errors['age']) ? 'is-invalid' : '' ?>"
           min="5" max="100" step="1" value="<?= e((string)($values['age'] ?? '')) ?>" required
           <?= isset($errors['age']) ? 'aria-invalid="true" aria-describedby="err-age"' : '' ?>>
    <?php if (isset($errors['age'])): ?>
      <p class="field-error" id="err-age"><?= e($errors['age']) ?></p>
    <?php endif; ?>
  </div>
  <div class="form-group">
    <label for="class">Klasa</label>
    <input type="text" id="class" name="class" class="form-control <?= isset($errors['class']) ? 'is-invalid' : '' ?>"
           value="<?= e($values['class'] ?? '') ?>" maxlength="50" placeholder="p.sh. 9A">
    <?php if (isset($errors['class'])): ?>
      <p class="field-error"><?= e($errors['class']) ?></p>
    <?php endif; ?>
  </div>
</div>

<div class="form-group">
  <label for="email">Email</label>
  <input type="email" id="email" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
         value="<?= e($values['email'] ?? '') ?>" maxlength="190" placeholder="student@shkolla.al"
         <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="err-email"' : '' ?>>
  <?php if (isset($errors['email'])): ?>
    <p class="field-error" id="err-email"><?= e($errors['email']) ?></p>
  <?php endif; ?>
</div>

<div class="form-group">
  <label for="status">Statusi</label>
  <select id="status" name="status" class="form-control">
    <?php foreach (STUDENT_STATUSES as $s): ?>
      <option value="<?= e($s) ?>" <?= ($values['status'] ?? 'active') === $s ? 'selected' : '' ?>>
        <?= e(ucfirst($s)) ?>
      </option>
    <?php endforeach; ?>
  </select>
</div>

<p class="muted small">Fushat me <span class="req">*</span> jane te detyrueshme.</p>
