<?php

namespace Modules\AppSEO\Support;

use Modules\AppWebsiteBuilder\Models\WebsiteAuditRun;

final class SeoSiteRunComparer
{
    /**
     * @return array{
     *     from_score: int,
     *     to_score: int,
     *     delta: int,
     *     improved: list<string>,
     *     worse: list<string>,
     * }
     */
    public function compare(WebsiteAuditRun $from, WebsiteAuditRun $to): array
    {
        $fromResult = is_array($from->result) ? $from->result : [];
        $toResult = is_array($to->result) ? $to->result : [];
        $fromScore = (int) ($fromResult['score'] ?? 0);
        $toScore = (int) ($toResult['score'] ?? 0);

        $fromIssues = $this->issueKeys($fromResult);
        $toIssues = $this->issueKeys($toResult);

        $improved = array_values(array_diff($fromIssues, $toIssues));
        $worse = array_values(array_diff($toIssues, $fromIssues));

        return [
            'from_score' => $fromScore,
            'to_score' => $toScore,
            'delta' => $toScore - $fromScore,
            'improved' => $improved,
            'worse' => $worse,
        ];
    }

    /**
     * @param  array<string, mixed>  $result
     * @return list<string>
     */
    protected function issueKeys(array $result): array
    {
        $fixes = is_array($result['fixes'] ?? null) ? $result['fixes'] : [];
        $keys = [];

        foreach ($fixes as $fix) {
            if (! is_array($fix)) {
                continue;
            }

            $area = trim((string) ($fix['area'] ?? ''));
            $issue = trim((string) ($fix['issue'] ?? ''));
            $label = trim($area.($issue !== '' ? ': '.$issue : ''));

            if ($label !== '') {
                $keys[] = $label;
            }
        }

        return array_values(array_unique($keys));
    }
}
