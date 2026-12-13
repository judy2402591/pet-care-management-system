<?php
declare(strict_types=1);

namespace PetCare\Services;

use PetCare\Core\Validator;
use PetCare\Services\Chat\ChatRule;

/** Lightweight multinomial Naive Bayes intent classifier for FAQ responses.
 * Trained from the small, transparent examples below; it is not a generative AI model.
 */
final class ChatbotService
{
    private const STOPWORDS = ['the','is','it','my','me','to','do','does','can','how','what','when','where','will','are','an','of','for','or','and','in','on','am','be','you','there','this','that','with','today','please'];

    /** @param ChatRule[] $rules Strategies tried first, in order; the Naive Bayes classifier is the final fallback. */
    public function __construct(private readonly array $rules = [])
    {
    }

    public const FALLBACK = 'I can help with appointments, appointment status, pets, care records and reminders. Try asking: “How do I book an appointment?”';
    private const INTENTS = [
        'appointment' => ['examples' => ['book an appointment','schedule a vet visit','make a clinic appointment','how can i visit the clinic','change my appointment date'], 'answer' => 'To request a visit, open Appointments, choose your pet, reason, date and time, then submit. The clinic must confirm it.'],
        'reminder' => ['examples' => ['when will i get a reminder','appointment notification alert','remind me before my visit','how do reminders work'], 'answer' => 'PetCare creates a reminder 30 minutes before a confirmed appointment. Browser notifications appear while the website is open.'],
        'pets' => ['examples' => ['add a new pet','create pet profile','edit my dog details','where are my pets','register my cat'], 'answer' => 'Open My Pets and complete the Add a pet form. Your pet profile is stored in the PetCare database.'],
        'records' => ['examples' => ['view medical history','check vaccination record','when is next vaccine due','show care records','medicine history'], 'answer' => 'Open Care Records to review medical history and upcoming care dates. Contact your veterinarian for medical advice.'],
        'cancel' => ['examples' => ['cancel my appointment','remove visit request','i cannot attend my booking','cancel appointment','cancel my booking','cancel visit'], 'answer' => 'You can cancel an appointment request while it is Pending from the Appointments page.'],
        'status' => ['examples' => ['is my appointment confirmed','check booking status','is it pending or rejected','appointment confirmation'], 'answer' => 'Open Appointments to see whether a request is Pending, Confirmed, Rejected or Cancelled.'],
        'greeting' => ['examples' => ['hello','hi there','good morning','hey petcare'], 'answer' => 'Hello! 🐾 I am the PetCare assistant. Ask me about appointments, pets, records or reminders.'],
    ];

    public function reply(mixed $message): string
    {
        $text = mb_strtolower(Validator::requiredString($message, 'Message', 300));
        foreach ($this->rules as $rule) {
            if ($rule->matches($text)) {
                return $rule->answer();
            }
        }
        $tokens = $this->tokens($text);
        if (!$tokens) return self::FALLBACK;
        $vocabulary = [];
        $documents = [];
        foreach (self::INTENTS as $intent => $data) {
            foreach ($data['examples'] as $example) {
                $words = $this->tokens($example);
                $documents[] = [$intent, $words];
                foreach ($words as $word) $vocabulary[$word] = true;
            }
        }
        $vocabSize = max(1, count($vocabulary));
        $bestIntent = null; $bestScore = -INF;
        foreach (self::INTENTS as $intent => $_) {
            $intentDocs = array_values(array_filter($documents, static fn ($doc) => $doc[0] === $intent));
            $wordCounts = []; $totalWords = 0;
            foreach ($intentDocs as [, $words]) foreach ($words as $word) { $wordCounts[$word] = ($wordCounts[$word] ?? 0) + 1; $totalWords++; }
            $score = log(count($intentDocs) / count($documents));
            foreach ($tokens as $word) $score += log((($wordCounts[$word] ?? 0) + 1) / ($totalWords + $vocabSize));
            if ($score > $bestScore) { $bestScore = $score; $bestIntent = $intent; }
        }
        // Avoid returning a confident-looking category for unrelated questions.
        $known = count(array_intersect($tokens, array_keys($vocabulary)));
        if ($known === 0) return self::FALLBACK;
        return self::INTENTS[$bestIntent]['answer'] ?? self::FALLBACK;
    }

    private function tokens(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]{2,}/u', $text, $matches);
        return array_values(array_diff($matches[0] ?? [], self::STOPWORDS));
    }
}
