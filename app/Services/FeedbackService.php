<?php
declare(strict_types=1);
namespace PetCare\Services;
use PDO;
use PetCare\Core\Validator;
use PetCare\Models\User;
final class FeedbackService
{
    public function __construct(private readonly PDO $pdo) {}
    public function submit(User $user, array $input): int
    {
        $rating = filter_var($input['rating'] ?? null, FILTER_VALIDATE_INT);
        if ($rating === false || $rating < 1 || $rating > 5) throw new \PetCare\Core\Exceptions\ValidationException('Choose a rating from 1 to 5.');
        $category = Validator::oneOf($input['category'] ?? null, ['Usability', 'Features', 'Performance', 'Design', 'Other'], 'feedback category');
        $comment = trim((string)($input['comment'] ?? ''));
        if (mb_strlen($comment) > 1500) throw new \PetCare\Core\Exceptions\ValidationException('Feedback must be 1,500 characters or fewer.');
        $stmt = $this->pdo->prepare('INSERT INTO feedback (user_id, rating, category, comment) VALUES (?, ?, ?, ?)');
        $stmt->execute([$user->id, $rating, $category, $comment]);
        return (int)$this->pdo->lastInsertId();
    }
    public function list(): array
    {
        return $this->pdo->query('SELECT f.id, u.name, f.rating, f.category, f.comment, f.created_at FROM feedback f JOIN users u ON u.id=f.user_id ORDER BY f.created_at DESC')->fetchAll();
    }
}
