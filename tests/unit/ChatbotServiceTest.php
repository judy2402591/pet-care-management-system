<?php
declare(strict_types=1);

namespace PetCare\Tests;

use PetCare\Core\Exceptions\ValidationException;
use PetCare\Services\Chat\ChatRule;
use PetCare\Services\Chat\KeywordRule;
use PetCare\Services\ChatbotService;

final class ChatbotServiceTest extends TestCase
{
    public function testKeywordRuleMatching(): void
    {
        $rule = new KeywordRule(['cancel'], 'Cancel it');
        $this->assertTrue($rule->matches('how do i cancel?'));
        $this->assertFalse($rule->matches('book'));
    }

    public function testDefaultRulesAnswerCommonQuestions(): void
    {
        $bot = new ChatbotService();
        $this->assertContains('Appointments', $bot->reply('How do I BOOK a visit?'));
        $this->assertContains('30 minutes', $bot->reply('reminder please'));
    }

    public function testFallbackAnswer(): void
    {
        $this->assertSame(ChatbotService::FALLBACK, (new ChatbotService())->reply('zzzz'));
    }

    public function testRulesAreInterchangeableStrategies(): void
    {
        $always = new class implements ChatRule {
            public function matches(string $message): bool
            {
                return true;
            }

            public function answer(): string
            {
                return 'custom';
            }
        };
        $this->assertSame('custom', (new ChatbotService([$always]))->reply('anything'));
    }

    public function testEmptyMessageIsRejected(): void
    {
        $this->assertThrows(ValidationException::class, fn () => (new ChatbotService())->reply('  '));
    }
}
