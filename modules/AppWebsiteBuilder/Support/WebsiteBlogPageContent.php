<?php

namespace Modules\AppWebsiteBuilder\Support;

use Illuminate\Support\Str;

final class WebsiteBlogPageContent
{
    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function buildPage(array $content): array
    {
        $siteName = WebsiteLandingHeaderCopy::shortSiteName(
            trim((string) ($content['site_name'] ?? __('Your business')))
        );
        $siteType = trim((string) ($content['site_type'] ?? $siteName));
        $userPrompt = trim((string) ($content['user_prompt'] ?? ''));

        $posts = self::postsForSite($siteName, $siteType, $userPrompt);

        return [
            'type' => 'blog',
            'headline' => __('Insights & stories'),
            'subheadline' => __('From the team at :name', ['name' => $siteName]),
            'body' => self::introCopy($siteName, $siteType, $userPrompt),
            'posts' => $posts,
        ];
    }

    /**
     * @return list<array{title: string, excerpt: string, body: string, date: string, category: string}>
     */
    public static function postsForSite(string $siteName, string $siteType, string $userPrompt): array
    {
        $topic = self::inferTopic($siteType, $userPrompt);
        $templates = self::postTemplates($topic, $siteName);

        $posts = [];
        $monthBase = now();

        foreach ($templates as $index => $template) {
            $posts[] = [
                'title' => $template['title'],
                'excerpt' => $template['excerpt'],
                'body' => $template['body'],
                'category' => $template['category'],
                'date' => $monthBase->copy()->subWeeks($index)->format('M j, Y'),
            ];
        }

        return $posts;
    }

    protected static function inferTopic(string $siteType, string $userPrompt): string
    {
        $haystack = strtolower($siteType.' '.$userPrompt);

        $rules = [
            'furniture' => ['furniture', 'sofa', 'chair', 'interior', 'home decor', 'mattress'],
            'cleaning' => ['cleaning', 'cleaner', 'janitorial', 'housekeep'],
            'beauty' => ['salon', 'beauty', 'spa', 'skincare', 'hair'],
            'food' => ['restaurant', 'food', 'cafe', 'catering', 'menu'],
            'tech' => ['software', 'tech', 'digital', 'saas', 'app'],
            'fitness' => ['gym', 'fitness', 'workout', 'trainer'],
        ];

        foreach ($rules as $topic => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($haystack, $keyword)) {
                    return $topic;
                }
            }
        }

        return 'business';
    }

    /**
     * @return list<array{title: string, excerpt: string, body: string, category: string}>
     */
    protected static function postTemplates(string $topic, string $siteName): array
    {
        return match ($topic) {
            'furniture' => [
                [
                    'category' => __('Styling'),
                    'title' => __('5 ways to refresh your living room on a budget'),
                    'excerpt' => __('Small swaps — lighting, textures, and layout — that make a big difference.'),
                    'body' => __('Start with a focal piece, layer textiles, and balance natural light. :name picks pieces that work in real homes, not just showrooms.', ['name' => $siteName]),
                ],
                [
                    'category' => __('Buying guide'),
                    'title' => __('How to choose a sofa that lasts'),
                    'excerpt' => __('Frame, foam, and fabric explained in plain language.'),
                    'body' => __('Look at joinery and seat depth first. Test cushions in person when you can — comfort beats trends every time.'),
                ],
                [
                    'category' => __('Care'),
                    'title' => __('Caring for wood and upholstery'),
                    'excerpt' => __('Simple routines to protect your investment year after year.'),
                    'body' => __('Dust wood weekly, blot spills quickly, and rotate cushions monthly for even wear.'),
                ],
                [
                    'category' => __('Trends'),
                    'title' => __('Warm minimalism is here to stay'),
                    'excerpt' => __('Soft neutrals, organic shapes, and honest materials.'),
                    'body' => __('The goal is calm, not empty — pair clean lines with one statement piece you love.'),
                ],
                [
                    'category' => __('Workspace'),
                    'title' => __('Building a home office you enjoy'),
                    'excerpt' => __('Ergonomics, storage, and style without clutter.'),
                    'body' => __('Position your desk for light, add adjustable seating, and hide cables for a clearer mind.'),
                ],
                [
                    'category' => __('Community'),
                    'title' => __('Inside :name', ['name' => $siteName]),
                    'excerpt' => __('What we are sourcing next and how we support local makers.'),
                    'body' => __('We partner with craftspeople who share our standards for quality and fair production.'),
                ],
            ],
            default => self::genericTemplates($siteName),
        };
    }

    /**
     * @return list<array{title: string, excerpt: string, body: string, category: string}>
     */
    protected static function genericTemplates(string $siteName): array
    {
        return [
            [
                'category' => __('Updates'),
                'title' => __('Welcome to the :name journal', ['name' => $siteName]),
                'excerpt' => __('News, guides, and ideas from our team.'),
                'body' => __('We will share practical tips and stories that reflect how we work with customers every day.'),
            ],
            [
                'category' => __('Guides'),
                'title' => __('Getting started made simple'),
                'excerpt' => __('A quick overview of what to expect when you work with us.'),
                'body' => __('From first contact to delivery, we focus on clear communication and realistic timelines.'),
            ],
            [
                'category' => __('Tips'),
                'title' => __('Questions we hear most often'),
                'excerpt' => __('Honest answers before you reach out.'),
                'body' => __('Pricing, timelines, and support — summarised so you can decide with confidence.'),
            ],
            [
                'category' => __('Industry'),
                'title' => __('Trends worth watching'),
                'excerpt' => __('What is changing in our space and how we adapt.'),
                'body' => __('We stay practical: new ideas only make the cut if they help our clients.'),
            ],
            [
                'category' => __('Behind the scenes'),
                'title' => __('How our team works day to day'),
                'excerpt' => __('People, process, and pride in the details.'),
                'body' => __('Quality comes from habits — checklists, reviews, and listening to feedback.'),
            ],
            [
                'category' => __('Community'),
                'title' => __('Customer stories'),
                'excerpt' => __('Real outcomes we are proud to share.'),
                'body' => __('Every project teaches us something; we pass those lessons on here.'),
            ],
        ];
    }

    protected static function introCopy(string $siteName, string $siteType, string $userPrompt): string
    {
        if ($userPrompt !== '') {
            return Str::limit(
                __('Articles inspired by what :name does best — drawn from your focus on :focus.', [
                    'name' => $siteName,
                    'focus' => Str::limit($siteType !== '' ? $siteType : $userPrompt, 80),
                ]),
                320,
            );
        }

        return __('Practical reads about products, care tips, and how we work — updated regularly by the :name team.', [
            'name' => $siteName,
        ]);
    }

    /**
     * @param  array<string, mixed>  $blogPage
     * @return list<array{title: string, excerpt: string, body: string, date: string, category: string}>
     */
    public static function postsFromPage(array $blogPage): array
    {
        $posts = $blogPage['posts'] ?? null;

        if (! is_array($posts) || $posts === []) {
            return [];
        }

        $normalized = [];

        foreach ($posts as $post) {
            if (! is_array($post)) {
                continue;
            }

            $title = trim((string) ($post['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $normalized[] = [
                'title' => $title,
                'excerpt' => trim((string) ($post['excerpt'] ?? '')),
                'body' => trim((string) ($post['body'] ?? '')),
                'date' => trim((string) ($post['date'] ?? '')),
                'category' => trim((string) ($post['category'] ?? __('Article'))),
            ];
        }

        return $normalized;
    }
}