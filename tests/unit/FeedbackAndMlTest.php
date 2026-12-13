<?php
declare(strict_types=1);
namespace PetCare\Tests;
use PetCare\Services\ChatbotService;
use PetCare\Services\FeedbackService;
final class FeedbackAndMlTest extends TestCase
{
    public function testNaiveBayesClassifiesAppointmentQuestions(): void
    {
        $reply = (new ChatbotService())->reply('Can I book a vet visit?');
        $this->assertContains('Appointments', $reply);
    }
    public function testNaiveBayesReturnsSafeFallbackForUnknownIntent(): void
    {
        $this->assertSame(ChatbotService::FALLBACK, (new ChatbotService())->reply('What is the weather today?'));
    }
    public function testFeedbackIsStoredWithAuthenticatedUserId(): void
    {
        $pdo = TestDatabase::create();
        [, $owner] = TestDatabase::seedUsers($pdo);
        $id = (new FeedbackService($pdo))->submit($owner, ['rating'=>5, 'category'=>'Usability', 'comment'=>'Very clear']);
        $stmt = $pdo->prepare('SELECT user_id, rating, category, comment FROM feedback WHERE id=?');
        $stmt->execute([$id]); $row = $stmt->fetch();
        $this->assertSame($owner->id, (int)$row['user_id']);
        $this->assertSame(5, (int)$row['rating']);
    }
}
