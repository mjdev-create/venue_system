<?php
declare(strict_types=1);
require_once __DIR__ . '/config/config.php';

$userId = $_GET['id'] ?? '';

if ($userId === '') {
    header('Location: ' . BASE_URL . '/register.php');
    exit;
}

$pageTitle = 'Set Up Security Questions';
require __DIR__ . '/php/includes/header.php';
?>

<div class="auth-wrap">
  <div class="auth-card">
    <h1>Set up security questions</h1>
    <p class="page-subtitle">Pick 3 different questions and answer them. These help verify your identity if you ever forget your password.</p>

    <form id="security-questions-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
      <input type="hidden" name="user_id" value="<?= htmlspecialchars($userId) ?>">

      <div class="field full">
        <label for="question_a">Question 1</label>
        <select id="question_a" name="question_a" class="question-select" required>
          <option value="">Select a question</option>
          <?php foreach (SECURITY_QUESTIONS as $key => $text): ?>
            <option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($text) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field full">
        <input type="text" name="answer_a" maxlength="100" placeholder="Your answer" required autocomplete="off">
      </div>

      <div class="field full">
        <label for="question_b">Question 2</label>
        <select id="question_b" name="question_b" class="question-select" required>
          <option value="">Select a question</option>
          <?php foreach (SECURITY_QUESTIONS as $key => $text): ?>
            <option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($text) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field full">
        <input type="text" name="answer_b" maxlength="100" placeholder="Your answer" required autocomplete="off">
      </div>

      <div class="field full">
        <label for="question_c">Question 3</label>
        <select id="question_c" name="question_c" class="question-select" required>
          <option value="">Select a question</option>
          <?php foreach (SECURITY_QUESTIONS as $key => $text): ?>
            <option value="<?= htmlspecialchars($key) ?>"><?= htmlspecialchars($text) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field full">
        <input type="text" name="answer_c" maxlength="100" placeholder="Your answer" required autocomplete="off">
      </div>

      <div id="security-questions-message" class="form-message"></div>
      <button type="submit" class="btn btn-primary btn-block" id="security-questions-submit">Continue</button>
    </form>
  </div>
</div>

<script src="<?= BASE_URL ?>/js/security_questions.js"></script>

<?php require __DIR__ . '/php/includes/footer.php'; ?>