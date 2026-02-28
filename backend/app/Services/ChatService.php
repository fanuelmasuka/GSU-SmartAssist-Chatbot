<?php

namespace App\Services;

use App\Models\KnowledgeBase;
use Illuminate\Support\Str;

class ChatService
{
    // Common spelling variations and synonyms
    private $wordVariations = [
        'hie' => ['hi', 'hello', 'hey'],
        'hi' => ['hello', 'hey', 'hie', 'greetings'],
        'hello' => ['hi', 'hey', 'hie', 'greetings'],
        'hey' => ['hi', 'hello', 'hie'],
        'programs' => ['programmes', 'courses', 'degrees', 'program'],
        'programmes' => ['programs', 'courses', 'degrees'],
        'courses' => ['programs', 'programmes', 'degrees'],
        'comerce' => ['commerce'],
        'commerce' => ['comerce', 'business', 'business sciences'],
        'business' => ['commerce', 'business sciences'],
        'business sciences' => ['commerce', 'business'],
        'engineering' => ['engineering and environment', 'engineering environment'],
        'natural resources' => ['natural resources and management', 'natural resources management'],
        'fees' => ['fee', 'tuition', 'cost', 'price', 'payment'],
        'fee' => ['fees', 'tuition', 'cost', 'price'],
        'list' => ['show', 'display', 'tell', 'give', 'all'],
        'show' => ['list', 'display', 'tell', 'give'],
        'available' => ['offered', 'have', 'provide', 'offer'],
        'undergraduate' => ['bachelor', 'degree', 'first degree'],
        'postgraduate' => ['masters', 'phd', 'graduate'],
        'conventional' => ['full time', 'fulltime', 'regular'],
        'attachment' => ['part time', 'parttime', 'industrial attachment'],
        'which' => ['what', 'what are', 'what is', 'tell me'],
        'what' => ['which', 'what are', 'what is'],
        'do you offer' => ['are available', 'do you have', 'are offered'],
        'do you have' => ['do you offer', 'are available', 'are offered'],
    ];

    public function getResponse(string $message, string $sessionId): array
    {
        $message = strtolower(trim($message));
        
        // Handle special list-type queries
        $listResponse = $this->handleListQueries($message);
        if ($listResponse) {
            return $listResponse;
        }
        
        // Normalize message with spelling variations
        $normalizedMessage = $this->normalizeMessage($message);
        
        // Get all active knowledge base entries
        $knowledgeBase = KnowledgeBase::where('is_active', true)
            ->orderBy('priority', 'desc')
            ->get();

        // First, check for exact matches (case-insensitive, ignoring punctuation)
        $cleanMessage = preg_replace('/[?.,!]/', '', $message);
        $cleanMessage = preg_replace('/\s+/', ' ', trim(strtolower($cleanMessage)));
        
        foreach ($knowledgeBase as $kb) {
            $cleanKbQuestion = preg_replace('/[?.,!]/', '', strtolower($kb->question));
            $cleanKbQuestion = preg_replace('/\s+/', ' ', trim($cleanKbQuestion));
            
            // Exact match (ignoring case and punctuation)
            if ($cleanMessage === $cleanKbQuestion) {
                $suggestions = $this->getSuggestions($kb->category, $kb->id);
                return [
                    'answer' => $kb->answer,
                    'category' => $kb->category,
                    'score' => 1.0,
                    'suggestions' => $suggestions,
                ];
            }
        }

        $bestMatch = null;
        $bestScore = 0;
        $category = null;
        $allMatches = [];

        // Check if query is specific (not a greeting)
        $isSpecificQuery = stripos($message, 'facult') !== false || 
                          stripos($message, 'requirement') !== false ||
                          stripos($message, 'program') !== false ||
                          stripos($message, 'fee') !== false ||
                          stripos($message, 'admission') !== false ||
                          stripos($message, 'apply') !== false ||
                          stripos($message, 'gsu') !== false ||
                          stripos($message, 'where') !== false ||
                          stripos($message, 'what is') !== false ||
                          stripos($message, 'what are') !== false ||
                          stripos($message, 'who') !== false ||
                          stripos($message, 'contact') !== false ||
                          stripos($message, 'account') !== false ||
                          stripos($message, 'understand') !== false ||
                          stripos($message, 'help') !== false;

        foreach ($knowledgeBase as $kb) {
            // Skip greetings if we have a specific query
            if ($isSpecificQuery && stripos(strtolower($kb->category), 'Greetings') !== false) {
                continue;
            }
            
            $score = $this->calculateMatchScore($normalizedMessage, $message, $kb);
            
            if ($score > 0.1) { // Lower threshold to catch more matches
                $allMatches[] = [
                    'kb' => $kb,
                    'score' => $score
                ];
            }
            
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = $kb;
                $category = $kb->category;
            }
        }

        // Lower threshold for "what is" queries (definition questions are important)
        $isDefinitionQuery = stripos($message, 'what is') !== false || stripos($message, 'what are') !== false;
        $isGreeting = stripos($message, 'hi') !== false || stripos($message, 'hello') !== false || 
                     stripos($message, 'hey') !== false || stripos($message, 'hie') !== false ||
                     stripos($message, 'greetings') !== false;
        $isFacultiesQuery = stripos($message, 'facult') !== false;
        $isRequirementsQuery = stripos($message, 'requirement') !== false || 
                               (stripos($message, 'what are') !== false && stripos($message, 'the') !== false && 
                                stripos($message, 'requirement') === false && count(explode(' ', trim($message))) <= 5);
        $isContactQuery = stripos($message, 'who') !== false && 
                         (stripos($message, 'contact') !== false || stripos($message, 'do i') !== false);
        $isAccountQuery = stripos($message, 'account') !== false;
        $isHelpQuery = stripos($message, 'understand') !== false || 
                      stripos($message, 'dont understand') !== false ||
                      (stripos($message, 'help') !== false && stripos($message, 'need') !== false);
        
        // Special boost for "which faculties" queries
        if (stripos($message, 'which') !== false && stripos($message, 'facult') !== false) {
            // Boost scores for faculty-related entries
            foreach ($allMatches as $key => $match) {
                $kb = $match['kb'];
                $keywords = $kb->keywords ? strtolower($kb->keywords) : '';
                if (stripos(strtolower($kb->question), 'facult') !== false || 
                    stripos(strtolower($kb->category), 'General') !== false ||
                    ($keywords && stripos($keywords, 'facult') !== false)) {
                    $allMatches[$key]['score'] += 0.4;
                    // Update best match if this is better
                    if ($allMatches[$key]['score'] > $bestScore) {
                        $bestScore = $allMatches[$key]['score'];
                        $bestMatch = $kb;
                        $category = $bestMatch->category;
                    }
                }
            }
        }
        
        // Special boost for "requirements" queries
        if ($isRequirementsQuery || (stripos($message, 'what are') !== false && stripos($message, 'requirement') !== false)) {
            // Boost scores for admission/requirements-related entries
            foreach ($allMatches as $key => $match) {
                $kb = $match['kb'];
                $keywords = $kb->keywords ? strtolower($kb->keywords) : '';
                if (stripos(strtolower($kb->category), 'Admissions') !== false || 
                    stripos(strtolower($kb->question), 'requirement') !== false ||
                    ($keywords && stripos($keywords, 'requirement') !== false)) {
                    $allMatches[$key]['score'] += 0.5;
                    // Update best match if this is better
                    if ($allMatches[$key]['score'] > $bestScore) {
                        $bestScore = $allMatches[$key]['score'];
                        $bestMatch = $kb;
                        $category = $bestMatch->category;
                    }
                }
            }
        }

        // Special boost for "who do I contact" queries
        if ($isContactQuery) {
            foreach ($allMatches as $key => $match) {
                $kb = $match['kb'];
                $keywords = $kb->keywords ? strtolower($kb->keywords) : '';
                if (stripos(strtolower($kb->question), 'who') !== false || 
                    stripos(strtolower($kb->question), 'contact') !== false ||
                    ($keywords && stripos($keywords, 'contact') !== false) ||
                    ($keywords && stripos($keywords, 'who') !== false)) {
                    $allMatches[$key]['score'] += 0.5;
                    if ($allMatches[$key]['score'] > $bestScore) {
                        $bestScore = $allMatches[$key]['score'];
                        $bestMatch = $kb;
                        $category = $bestMatch->category;
                    }
                }
            }
        }

        // Special boost for "student account" queries
        if ($isAccountQuery) {
            foreach ($allMatches as $key => $match) {
                $kb = $match['kb'];
                $keywords = $kb->keywords ? strtolower($kb->keywords) : '';
                if (stripos(strtolower($kb->question), 'account') !== false || 
                    stripos(strtolower($kb->question), 'student') !== false ||
                    ($keywords && stripos($keywords, 'account') !== false)) {
                    $allMatches[$key]['score'] += 0.4;
                    if ($allMatches[$key]['score'] > $bestScore) {
                        $bestScore = $allMatches[$key]['score'];
                        $bestMatch = $kb;
                        $category = $bestMatch->category;
                    }
                }
            }
        }

        // Special boost for "help" or "don't understand" queries
        if ($isHelpQuery) {
            foreach ($allMatches as $key => $match) {
                $kb = $match['kb'];
                $keywords = $kb->keywords ? strtolower($kb->keywords) : '';
                if (stripos(strtolower($kb->question), 'contact') !== false || 
                    stripos(strtolower($kb->question), 'help') !== false ||
                    stripos(strtolower($kb->question), 'who') !== false ||
                    ($keywords && stripos($keywords, 'help') !== false) ||
                    ($keywords && stripos($keywords, 'contact') !== false)) {
                    $allMatches[$key]['score'] += 0.4;
                    if ($allMatches[$key]['score'] > $bestScore) {
                        $bestScore = $allMatches[$key]['score'];
                        $bestMatch = $kb;
                        $category = $bestMatch->category;
                    }
                }
            }
        }
        
        // Sort all matches by score after boosting
        usort($allMatches, function($a, $b) {
            return $b['score'] <=> $a['score'];
        });
        
        // Update best match from sorted list if needed
        if (!empty($allMatches) && $allMatches[0]['score'] > $bestScore) {
            $bestMatch = $allMatches[0]['kb'];
            $bestScore = $allMatches[0]['score'];
            $category = $bestMatch->category;
        }
        
        // Use lower threshold for important query types
        $threshold = 0.15;
        if ($isDefinitionQuery || $isGreeting || $isFacultiesQuery || $isRequirementsQuery || 
            $isContactQuery || $isAccountQuery || $isHelpQuery) {
            $threshold = 0.08; // Much lower threshold for these important queries
        }

        // If we have a good match, return it
        if ($bestMatch && $bestScore > $threshold) {
            $suggestions = $this->getSuggestions($category, $bestMatch->id);
            
            // Enhance answer if it's a program-related question
            $answer = $this->enhanceAnswer($bestMatch, $message, $allMatches);
            
            return [
                'answer' => $answer,
                'category' => $category,
                'score' => $bestScore,
                'suggestions' => $suggestions,
            ];
        }

        // Default response for unmatched queries
        return [
            'answer' => "I'm sorry, I couldn't find a specific answer to your question. Please try rephrasing your question or contact the ICTS department for assistance. You can also browse our FAQ section for common questions.",
            'category' => 'general',
            'score' => 0,
            'suggestions' => $this->getGeneralSuggestions(),
        ];
    }

    private function normalizeMessage(string $message): string
    {
        // Normalize "which" to "what" for better matching
        $message = preg_replace('/\bwhich\b/i', 'what', $message);
        
        $words = explode(' ', $message);
        $normalized = [];
        
        foreach ($words as $word) {
            $word = trim($word);
            if (isset($this->wordVariations[$word])) {
                // Use the first variation (most common)
                $normalized[] = $this->wordVariations[$word][0];
            } else {
                $normalized[] = $word;
            }
        }
        
        return implode(' ', $normalized);
    }

    private function calculateMatchScore(string $normalizedMessage, string $originalMessage, KnowledgeBase $kb): float
    {
        $score = 0;
        $messageWords = $this->extractWords($normalizedMessage);
        $originalWords = $this->extractWords($originalMessage);
        $questionWords = $this->extractWords(strtolower($kb->question));
        $keywordWords = $kb->keywords ? $this->extractWords(strtolower($kb->keywords)) : [];

        // Check for primary intent keywords (fees, programs, etc.) - boost score if category matches
        $primaryKeywords = ['fee', 'fees', 'tuition', 'cost', 'price'];
        $hasPrimaryKeyword = false;
        foreach ($primaryKeywords as $keyword) {
            if (in_array($keyword, $messageWords) || in_array($keyword, $originalWords)) {
                $hasPrimaryKeyword = true;
                // Boost if category matches
                if ($kb->category === 'Fees') {
                    $score += 0.3;
                }
                break;
            }
        }

        // Special boost for "faculty of commerce" -> Business Sciences fees
        if ((stripos($originalMessage, 'faculty of commerce') !== false || stripos($originalMessage, 'commerce faculty') !== false) && 
            (stripos($originalMessage, 'fee') !== false || stripos($originalMessage, 'cost') !== false) &&
            stripos($kb->question, 'business sciences') !== false && $kb->category === 'Fees') {
            $score += 0.4;
        }

        // Boost for "faculty of engineering" program queries
        if (stripos($originalMessage, 'faculty of engineering') !== false && 
            stripos($originalMessage, 'program') !== false &&
            stripos($kb->question, 'engineering') !== false && $kb->category === 'Academics') {
            $score += 0.3;
        }

        // Boost for specific program queries (Mining, Accounting, etc.)
        $specificPrograms = ['mining engineering', 'metallurgical engineering', 'geomatics', 'surveying', 
                            'animal science', 'crop science', 'agricultural economics', 'geography', 
                            'accounting', 'marketing', 'mathematics', 'statistics'];
        foreach ($specificPrograms as $program) {
            if (stripos($originalMessage, $program) !== false && stripos($kb->question, $program) !== false) {
                $score += 0.3;
                break;
            }
        }

        // Boost for department queries
        if (stripos($originalMessage, 'department') !== false && stripos($kb->question, 'department') !== false) {
            $score += 0.2;
        }

        // Special boost for "which faculties" queries
        if (stripos($originalMessage, 'which') !== false && stripos($originalMessage, 'facult') !== false) {
            if (stripos(strtolower($kb->question), 'facult') !== false || 
                stripos(strtolower($kb->category), 'General') !== false ||
                (stripos(strtolower($kb->keywords), 'facult') !== false && $kb->keywords)) {
                $score += 0.5; // Strong boost for faculty queries
            }
        }

        // Special boost for "requirements" queries
        if (stripos($originalMessage, 'requirement') !== false || 
            (stripos($originalMessage, 'what are') !== false && stripos($originalMessage, 'the') !== false && 
             count(explode(' ', trim($originalMessage))) <= 5)) {
            if (stripos(strtolower($kb->category), 'Admissions') !== false || 
                stripos(strtolower($kb->question), 'requirement') !== false ||
                (stripos(strtolower($kb->keywords), 'requirement') !== false && $kb->keywords)) {
                $score += 0.5; // Strong boost for requirements queries
            }
        }

        // Special boost for "who do I contact" or "who to contact" queries
        if (stripos($originalMessage, 'who') !== false && 
            (stripos($originalMessage, 'contact') !== false || stripos($originalMessage, 'do i') !== false)) {
            if (stripos(strtolower($kb->question), 'who') !== false || 
                stripos(strtolower($kb->question), 'contact') !== false ||
                (stripos(strtolower($kb->keywords), 'contact') !== false && $kb->keywords) ||
                (stripos(strtolower($kb->keywords), 'who') !== false && $kb->keywords)) {
                $score += 0.5; // Strong boost for contact queries
            }
        }

        // Special boost for "student account" queries
        if (stripos($originalMessage, 'account') !== false || 
            (stripos($originalMessage, 'student') !== false && stripos($originalMessage, 'account') !== false)) {
            if (stripos(strtolower($kb->question), 'account') !== false || 
                stripos(strtolower($kb->question), 'student') !== false ||
                (stripos(strtolower($kb->keywords), 'account') !== false && $kb->keywords)) {
                $score += 0.4; // Boost for account queries
            }
        }

        // Special boost for "don't understand" or "need help" queries
        if (stripos($originalMessage, 'understand') !== false || 
            stripos($originalMessage, 'dont understand') !== false ||
            (stripos($originalMessage, 'help') !== false && stripos($originalMessage, 'need') !== false)) {
            if (stripos(strtolower($kb->question), 'contact') !== false || 
                stripos(strtolower($kb->question), 'help') !== false ||
                stripos(strtolower($kb->question), 'who') !== false ||
                (stripos(strtolower($kb->keywords), 'help') !== false && $kb->keywords) ||
                (stripos(strtolower($kb->keywords), 'contact') !== false && $kb->keywords)) {
                $score += 0.4; // Boost for help/contact queries
            }
        }

        // Special boost for "what is" queries - these are definition questions
        if ((stripos($originalMessage, 'what is') !== false || stripos($originalMessage, 'what are') !== false) &&
            (stripos($kb->question, 'what is') !== false || stripos($kb->question, 'what are') !== false)) {
            // Check if the main subject matches (e.g., "gsu" in both)
            $messageSubject = preg_replace('/\b(what|is|are|the|a|an)\b/i', '', $originalMessage);
            $messageSubject = trim($messageSubject);
            $questionSubject = preg_replace('/\b(what|is|are|the|a|an)\b/i', '', strtolower($kb->question));
            $questionSubject = preg_replace('/[?.,!]/', '', $questionSubject);
            $questionSubject = trim($questionSubject);
            
            if (stripos($questionSubject, $messageSubject) !== false || stripos($messageSubject, $questionSubject) !== false) {
                $score += 0.5; // Strong boost for matching "what is" queries
            }
        }
        
        // Direct boost for "gsu" queries matching GSU-related questions
        if (stripos($originalMessage, 'gsu') !== false && 
            (stripos($kb->question, 'gsu') !== false || stripos($kb->question, 'gwanda state university') !== false)) {
            $score += 0.3; // Boost for GSU-related queries
        }

        // Normalize "which" to "what" in question for matching
        $normalizedQuestion = preg_replace('/\bwhich\b/i', 'what', strtolower($kb->question));
        $normalizedQuestionWords = $this->extractWords($normalizedQuestion);
        
        // Remove punctuation and extra spaces from question for better matching
        $cleanQuestion = preg_replace('/[?.,!]/', '', strtolower($kb->question));
        $cleanQuestion = preg_replace('/\s+/', ' ', trim($cleanQuestion));
        $cleanNormalizedMessage = preg_replace('/[?.,!]/', '', $normalizedMessage);
        $cleanNormalizedMessage = preg_replace('/\s+/', ' ', trim($cleanNormalizedMessage));
        $cleanOriginalMessage = preg_replace('/[?.,!]/', '', $originalMessage);
        $cleanOriginalMessage = preg_replace('/\s+/', ' ', trim($cleanOriginalMessage));
        
        // Exact phrase match (highest priority) - check both with and without punctuation
        if (stripos($cleanQuestion, $cleanNormalizedMessage) !== false || stripos($cleanNormalizedMessage, $cleanQuestion) !== false) {
            $score += 0.6; // Increased boost for exact matches
        }
        
        // Also check original message against clean question
        if (stripos($cleanQuestion, $cleanOriginalMessage) !== false || stripos($cleanOriginalMessage, $cleanQuestion) !== false) {
            $score += 0.55;
        }
        
        // Match with normalized question (handles which/what variations)
        $cleanNormalizedQuestion = preg_replace('/[?.,!]/', '', $normalizedQuestion);
        if (stripos($cleanNormalizedQuestion, $cleanNormalizedMessage) !== false || stripos($cleanNormalizedMessage, $cleanNormalizedQuestion) !== false) {
            $score += 0.45;
        }

        // Original message match (without punctuation)
        $cleanOriginalMessage = preg_replace('/[?.,!]/', '', $originalMessage);
        $cleanKbQuestion = preg_replace('/[?.,!]/', '', strtolower($kb->question));
        if (stripos($cleanKbQuestion, $cleanOriginalMessage) !== false || stripos($cleanOriginalMessage, $cleanKbQuestion) !== false) {
            $score += 0.4;
        }

        // Check question match with fuzzy matching (use normalized question words)
        $questionMatches = 0;
        $totalQuestionWords = count($normalizedQuestionWords);
        
        // Special handling for short queries (like "what is gsu" = 3 words)
        $isShortQuery = count($messageWords) <= 4;
        
        foreach ($messageWords as $msgWord) {
            foreach ($normalizedQuestionWords as $qWord) {
                // Exact match
                if ($msgWord === $qWord) {
                    $questionMatches += 1;
                    break;
                }
                // Fuzzy match (Levenshtein distance)
                elseif (strlen($msgWord) > 2 && strlen($qWord) > 2) {
                    $distance = levenshtein($msgWord, $qWord);
                    $maxLen = max(strlen($msgWord), strlen($qWord));
                    $similarity = 1 - ($distance / $maxLen);
                    
                    if ($similarity > 0.7) { // 70% similarity
                        $questionMatches += $similarity;
                        break;
                    }
                }
            }
        }
        
        if ($totalQuestionWords > 0) {
            $wordMatchScore = ($questionMatches / $totalQuestionWords) * 0.4;
            // Boost for short queries that match well
            if ($isShortQuery && $questionMatches >= count($messageWords) * 0.8) {
                $wordMatchScore *= 1.5; // 50% boost for good short query matches
            }
            $score += $wordMatchScore;
        }

        // Check keyword match with fuzzy matching
        if (!empty($keywordWords)) {
            $keywordMatches = 0;
            $totalKeywordWords = count($keywordWords);
            
            foreach ($messageWords as $msgWord) {
                foreach ($keywordWords as $keyWord) {
                    // Exact match
                    if ($msgWord === $keyWord) {
                        $keywordMatches += 1;
                        break;
                    }
                    // Fuzzy match
                    elseif (strlen($msgWord) > 2 && strlen($keyWord) > 2) {
                        $distance = levenshtein($msgWord, $keyWord);
                        $maxLen = max(strlen($msgWord), strlen($keyWord));
                        $similarity = 1 - ($distance / $maxLen);
                        
                        if ($similarity > 0.7) {
                            $keywordMatches += $similarity;
                            break;
                        }
                    }
                }
            }
            
            if ($totalKeywordWords > 0) {
                $score += ($keywordMatches / $totalKeywordWords) * 0.3;
            }
        }

        // Check for word variations
        foreach ($this->wordVariations as $variation => $synonyms) {
            if (in_array($variation, $originalWords)) {
                foreach ($synonyms as $synonym) {
                    if (in_array($synonym, $questionWords) || in_array($synonym, $keywordWords)) {
                        $score += 0.2;
                        break;
                    }
                }
            }
        }

        // Priority boost
        $score += ($kb->priority / 10) * 0.1;

        return min($score, 1.0);
    }

    private function handleListQueries(string $message): ?array
    {
        // Normalize "which" to "what" for list query detection
        $normalizedMessage = preg_replace('/\bwhich\b/i', 'what', $message);
        
        // Special handling for "programs with fees" or "programs and fees"
        if ((stripos($normalizedMessage, 'program') !== false || stripos($normalizedMessage, 'course') !== false) && 
            (stripos($normalizedMessage, 'fee') !== false || stripos($normalizedMessage, 'cost') !== false || stripos($normalizedMessage, 'price') !== false)) {
            return $this->getProgramsWithFees();
        }
        
        // Don't handle list queries if user is asking about something else (like fees alone)
        $excludeKeywords = ['fee', 'cost', 'price', 'tuition', 'payment', 'how much', 'what is the', 'tell me about'];
        $hasExclude = false;
        foreach ($excludeKeywords as $exclude) {
            if (stripos($normalizedMessage, $exclude) !== false) {
                // But allow if it's asking for programs WITH fees
                if (stripos($normalizedMessage, 'program') === false && stripos($normalizedMessage, 'course') === false) {
                    $hasExclude = true;
                    break;
                }
            }
        }
        
        if ($hasExclude) {
            return null; // Let normal matching handle it
        }

        // Expanded list keywords to include "which", "on offer", "do you offer", etc.
        $listKeywords = ['list', 'show', 'all', 'available', 'what are', 'which are', 'what do you', 'which do you', 
                        'tell me all', 'give me all', 'do you offer', 'do you have', 'are available', 'are on offer', 
                        'on offer', 'what programs', 'which programs', 'what courses', 'which courses'];
        $isListQuery = false;
        
        foreach ($listKeywords as $keyword) {
            if (stripos($normalizedMessage, $keyword) !== false) {
                $isListQuery = true;
                break;
            }
        }
        
        // Also check for program-related queries with "which" or "what" at the start
        if (!$isListQuery && (stripos($normalizedMessage, 'which') === 0 || stripos($normalizedMessage, 'what') === 0)) {
            if (stripos($normalizedMessage, 'program') !== false || stripos($normalizedMessage, 'course') !== false || 
                stripos($normalizedMessage, 'degree') !== false) {
                $isListQuery = true;
            }
        }
        
        // Special case: "which programs do you offer" or "which programs are on offer"
        if (!$isListQuery && stripos($normalizedMessage, 'program') !== false) {
            if (stripos($normalizedMessage, 'do you offer') !== false || 
                stripos($normalizedMessage, 'are on offer') !== false || 
                stripos($normalizedMessage, 'are available') !== false ||
                stripos($normalizedMessage, 'do you have') !== false) {
                $isListQuery = true;
            }
        }

        if ($isListQuery) {
            // Check for specific faculty (use original message for faculty detection)
            $faculty = null;
            if (stripos($normalizedMessage, 'engineering') !== false && stripos($normalizedMessage, 'environment') !== false) {
                $faculty = 'engineering';
            } elseif (stripos($normalizedMessage, 'natural resources') !== false && stripos($normalizedMessage, 'management') !== false) {
                $faculty = 'natural resources';
            } elseif (stripos($normalizedMessage, 'business sciences') !== false || (stripos($normalizedMessage, 'business') !== false && stripos($normalizedMessage, 'science') !== false)) {
                $faculty = 'business sciences';
            } elseif (stripos($normalizedMessage, 'commerce') !== false || stripos($normalizedMessage, 'comerce') !== false) {
                // Map commerce to business sciences (they're the same)
                $faculty = 'business sciences';
            } elseif (stripos($normalizedMessage, 'arts') !== false || stripos($normalizedMessage, 'art') !== false) {
                $faculty = 'arts';
            } elseif (stripos($normalizedMessage, 'science') !== false && stripos($normalizedMessage, 'natural') === false && stripos($normalizedMessage, 'business') === false) {
                $faculty = 'science';
            } elseif (stripos($normalizedMessage, 'education') !== false) {
                $faculty = 'education';
            } elseif (stripos($normalizedMessage, 'agriculture') !== false) {
                $faculty = 'agriculture';
            } elseif (stripos($normalizedMessage, 'social') !== false) {
                $faculty = 'social sciences';
            }

            // Check for program type
            $programType = null;
            if (stripos($normalizedMessage, 'undergraduate') !== false || stripos($normalizedMessage, 'bachelor') !== false) {
                $programType = 'undergraduate';
            } elseif (stripos($normalizedMessage, 'postgraduate') !== false || stripos($normalizedMessage, 'masters') !== false || stripos($normalizedMessage, 'phd') !== false) {
                $programType = 'postgraduate';
            } elseif (stripos($normalizedMessage, 'diploma') !== false) {
                $programType = 'diploma';
            }

            // Handle program listing
            if (stripos($normalizedMessage, 'program') !== false || stripos($normalizedMessage, 'course') !== false || stripos($normalizedMessage, 'degree') !== false) {
                // Faculty-specific listing
                if ($faculty) {
                    return $this->getFacultyPrograms($faculty);
                }
                
                // Program type-specific listing
                if ($programType) {
                    return $this->getProgramTypeListing($programType);
                }
                
                // General program listing
                return $this->getAllProgramsListing();
            }
        }

        return null;
    }

    private function getFacultyPrograms(string $faculty): array
    {
        $facultyMap = [
            'engineering' => [
                'title' => 'Engineering and the Environment Programs',
                'programs' => "**Department of Mining Engineering:**\n• Bachelor of Science Honours in Mining Engineering (4 Years)\n\n**Department of Metallurgical Engineering:**\n• Bachelor of Science Honours in Metallurgical Engineering (4 Years)\n\n**Department of Geomatics and Surveying:**\n• Bachelor of Science Honours in Geomatics and Surveying (5 Years)\n\nContact the Faculty of Engineering and the Environment for admission requirements.",
                'faculty' => 'Faculty of Engineering and the Environment'
            ],
            'natural resources' => [
                'title' => 'Natural Resources Management and Agriculture Programs',
                'programs' => "**Department of Animal Science:**\n• Bachelor of Science Honours in Animal Science (4 Years)\n\n**Department of Crop Science:**\n• Bachelor of Science Honours in Crop Science (4 Years)\n\n**Agricultural Economics:**\n• Bachelor of Agricultural Economics (4 Years)\n\n**Geography and Environmental Science:**\n• Bachelor of Science Honours in Geography and Environmental Science (4 Years)\n\n**Department of Accounting:**\n• Bachelor of Commerce Honours in Accounting (4 Years)\n\n**Department of Marketing:**\n• Bachelor of Commerce Honours in Marketing (4 Years)\n\n**Department of Mathematics and Statistics:**\n• Bachelor Honours in Mathematics & Statistics (4 Years)\n\nContact the Faculty of Natural Resources Management and Agriculture for admission requirements.",
                'faculty' => 'Faculty of Natural Resources Management and Agriculture'
            ],
            'business sciences' => [
                'title' => 'Business Sciences Programs',
                'programs' => "The Faculty of Natural Resources Management and Agriculture includes:\n\n**Department of Accounting:**\n• Bachelor of Commerce Honours in Accounting (4 Years)\n\n**Department of Marketing:**\n• Bachelor of Commerce Honours in Marketing (4 Years)\n\n**Department of Mathematics and Statistics:**\n• Bachelor Honours in Mathematics & Statistics (4 Years)\n\nNote: Accounting, Marketing, and Mathematics & Statistics are part of the Faculty of Natural Resources Management and Agriculture. Contact the relevant department for admission requirements.",
                'faculty' => 'Faculty of Natural Resources Management and Agriculture'
            ],
            'commerce' => [
                'title' => 'Commerce Programs',
                'programs' => "• Bachelor of Commerce in Accounting\n• Bachelor of Commerce in Business Management\n• Bachelor of Commerce in Economics\n• Bachelor of Commerce in Banking and Finance\n• Postgraduate programs in Commerce (Masters, PhD)",
                'faculty' => 'Faculty of Commerce'
            ],
            'arts' => [
                'title' => 'Arts Programs',
                'programs' => "• Bachelor of Arts in Languages and Literature\n• Bachelor of Arts in History\n• Bachelor of Arts in Philosophy\n• Bachelor of Arts in Religious Studies\n• Postgraduate programs in Arts (Honours, Masters, PhD)",
                'faculty' => 'Faculty of Arts'
            ],
            'science' => [
                'title' => 'Science Programs',
                'programs' => "• Bachelor of Science in Mathematics\n• Bachelor of Science in Physics\n• Bachelor of Science in Chemistry\n• Bachelor of Science in Biology\n• Bachelor of Science in Computer Science\n• Postgraduate programs in various science disciplines",
                'faculty' => 'Faculty of Science'
            ],
            'education' => [
                'title' => 'Education Programs',
                'programs' => "• Bachelor of Education (various subject specializations)\n• Diploma in Education\n• Postgraduate programs in Education (Masters, PhD)",
                'faculty' => 'Faculty of Education'
            ],
            'agriculture' => [
                'title' => 'Agriculture Programs',
                'programs' => "• Bachelor of Science in Agriculture\n• Bachelor of Science in Agricultural Economics\n• Diploma in Agriculture\n• Postgraduate programs in Agriculture",
                'faculty' => 'Faculty of Agriculture'
            ],
            'social sciences' => [
                'title' => 'Social Sciences Programs',
                'programs' => "• Bachelor of Arts in Sociology\n• Bachelor of Arts in Psychology\n• Bachelor of Arts in Political Science\n• Postgraduate programs in Social Sciences",
                'faculty' => 'Faculty of Social Sciences'
            ],
        ];

        if (isset($facultyMap[$faculty])) {
            $info = $facultyMap[$faculty];
            $answer = "**{$info['title']}**\n\n";
            $answer .= "The {$info['faculty']} at GSU offers:\n\n";
            $answer .= $info['programs'] . "\n\n";
            $answer .= "For specific admission requirements and program details, please contact the {$info['faculty']} or visit www.gsu.ac.zw";

            return [
                'answer' => $answer,
                'category' => 'Academics',
                'score' => 1.0,
                'suggestions' => $this->getSuggestions('Academics', 0),
            ];
        }

        return $this->getAllProgramsListing();
    }

    private function getProgramTypeListing(string $type): array
    {
        $typeMap = [
            'undergraduate' => [
                'title' => 'Undergraduate Programs',
                'description' => "GSU offers various undergraduate degree programs across all faculties. Programs typically take 3-4 years depending on the field of study.\n\n**By Faculty:**\n• **Arts**: Bachelor of Arts in Languages, Literature, History, Philosophy, Religious Studies\n• **Commerce**: Bachelor of Commerce in Accounting, Business Management, Economics, Banking, Finance\n• **Science**: Bachelor of Science in Mathematics, Physics, Chemistry, Biology, Computer Science\n• **Education**: Bachelor of Education (various specializations)\n• **Agriculture**: Bachelor of Science in Agriculture, Agricultural Economics\n• **Social Sciences**: Bachelor of Arts in Sociology, Psychology, Political Science"
            ],
            'postgraduate' => [
                'title' => 'Postgraduate Programs',
                'description' => "GSU offers postgraduate programs including:\n• Honours degrees\n• Masters programs (1-2 years)\n• PhD programs (3-5 years)\n\nPostgraduate programs are available across all faculties. Contact the relevant faculty for specific program details and admission requirements."
            ],
            'diploma' => [
                'title' => 'Diploma Programs',
                'description' => "Diploma programs at GSU typically take 2-3 years and provide practical skills for specific careers. Diplomas are available in:\n• Education\n• Agriculture\n• Various other fields\n\nContact the relevant faculty for specific diploma program details."
            ],
        ];

        if (isset($typeMap[$type])) {
            $info = $typeMap[$type];
            $answer = "**{$info['title']}**\n\n";
            $answer .= $info['description'] . "\n\n";
            $answer .= "For detailed information, visit www.gsu.ac.zw or contact the admissions office.";

            return [
                'answer' => $answer,
                'category' => 'Academics',
                'score' => 1.0,
                'suggestions' => $this->getSuggestions('Academics', 0),
            ];
        }

        return $this->getAllProgramsListing();
    }

    private function getAllProgramsListing(): array
    {
        $answer = "GSU offers programs across two main faculties:\n\n";
        $answer .= "**Faculty of Engineering and the Environment:**\n";
        $answer .= "• Bachelor of Science Honours in Mining Engineering (4 Years)\n";
        $answer .= "• Bachelor of Science Honours in Metallurgical Engineering (4 Years)\n";
        $answer .= "• Bachelor of Science Honours in Geomatics and Surveying (5 Years)\n\n";
        $answer .= "**Faculty of Natural Resources Management and Agriculture:**\n";
        $answer .= "• Bachelor of Science Honours in Animal Science (4 Years)\n";
        $answer .= "• Bachelor of Science Honours in Crop Science (4 Years)\n";
        $answer .= "• Bachelor of Agricultural Economics (4 Years)\n";
        $answer .= "• Bachelor of Science Honours in Geography and Environmental Science (4 Years)\n";
        $answer .= "• Bachelor of Commerce Honours in Accounting (4 Years)\n";
        $answer .= "• Bachelor of Commerce Honours in Marketing (4 Years)\n";
        $answer .= "• Bachelor Honours in Mathematics & Statistics (4 Years)\n\n";
        $answer .= "For specific program details and entry requirements, please contact the relevant department or visit our website at www.gsu.ac.zw";

        return [
            'answer' => $answer,
            'category' => 'Academics',
            'score' => 1.0,
            'suggestions' => $this->getSuggestions('Academics', 0),
        ];
    }

    private function getProgramsWithFees(): array
    {
        $answer = "GSU Programs and 2026 Fees:\n\n";
        $answer .= "**Faculty of Engineering and the Environment:**\n";
        $answer .= "• Mining Engineering (4 Years)\n";
        $answer .= "• Metallurgical Engineering (4 Years)\n";
        $answer .= "• Geomatics and Surveying (5 Years)\n";
        $answer .= "• **Fees:** Conventional $949.00/year | Attachment $486.00/year\n\n";
        $answer .= "**Faculty of Natural Resources Management and Agriculture:**\n";
        $answer .= "• Animal Science (4 Years)\n";
        $answer .= "• Crop Science (4 Years)\n";
        $answer .= "• Agricultural Economics (4 Years)\n";
        $answer .= "• Geography and Environmental Science (4 Years)\n";
        $answer .= "• Accounting (4 Years)\n";
        $answer .= "• Marketing (4 Years)\n";
        $answer .= "• Mathematics & Statistics (4 Years)\n";
        $answer .= "• **Fees:** Conventional $874.00/year | Attachment $456.00/year\n\n";
        $answer .= "**Postgraduate:**\n";
        $answer .= "• Master of Philosophy: $850.00/year\n\n";
        $answer .= "For specific program details and entry requirements, contact the relevant department. Visit www.gsu.ac.zw for complete information.";

        return [
            'answer' => $answer,
            'category' => 'Academics',
            'score' => 1.0,
            'suggestions' => $this->getSuggestions('Academics', 0),
        ];
    }

    private function enhanceAnswer(KnowledgeBase $kb, string $message, array $allMatches): string
    {
        $answer = $kb->answer;
        
        // Only enhance if it's a general program question, not a specific one
        $isSpecificQuery = stripos($message, 'fee') !== false || 
                          stripos($message, 'cost') !== false || 
                          stripos($message, 'list') !== false ||
                          stripos($message, 'show') !== false ||
                          stripos($message, 'in arts') !== false ||
                          stripos($message, 'in commerce') !== false ||
                          stripos($message, 'in science') !== false;
        
        // If asking about programs and we have multiple program matches, enhance the answer
        if (stripos($message, 'program') !== false && stripos($kb->category, 'Academics') !== false && !$isSpecificQuery) {
            $relatedPrograms = array_slice($allMatches, 0, 3);
            if (count($relatedPrograms) > 1) {
                $answer .= "\n\n**Related Programs:**\n";
                foreach ($relatedPrograms as $match) {
                    if ($match['kb']->id !== $kb->id && stripos($match['kb']->category, 'Academics') !== false) {
                        $answer .= "• " . $match['kb']->question . "\n";
                    }
                }
            }
        }

        return $answer;
    }

    private function extractWords(string $text): array
    {
        // Remove common stop words and extract meaningful words
        $stopWords = ['the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with', 'by', 'is', 'are', 'was', 'were', 'be', 'been', 'have', 'has', 'had', 'do', 'does', 'did', 'will', 'would', 'should', 'could', 'may', 'might', 'must', 'can'];
        
        // Remove punctuation and split
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', '', $text);
        $words = preg_split('/\s+/', strtolower($text));
        $words = array_filter($words, function($word) use ($stopWords) {
            return strlen($word) > 1 && !in_array($word, $stopWords);
        });
        
        return array_values($words);
    }

    private function getSuggestions(string $category, int $excludeId): array
    {
        return KnowledgeBase::where('category', $category)
            ->where('id', '!=', $excludeId)
            ->where('is_active', true)
            ->orderBy('priority', 'desc')
            ->limit(3)
            ->pluck('question')
            ->toArray();
    }

    private function getGeneralSuggestions(): array
    {
        return KnowledgeBase::where('is_active', true)
            ->orderBy('priority', 'desc')
            ->limit(5)
            ->pluck('question')
            ->toArray();
    }
}
