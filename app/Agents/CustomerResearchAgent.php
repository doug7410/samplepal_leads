<?php

namespace App\Agents;

use App\Models\Territory;
use JsonException;

class CustomerResearchAgent
{
    /**
     * Fix website URLs that are actually email addresses
     */
    private function fixWebsiteUrl(string $website): string
    {
        if (str_starts_with($website, 'mailto:')) {
            preg_match('/mailto:.*@(.+)/', $website, $matches);
            if (isset($matches[1])) {
                return 'https://'.$matches[1];
            }
        }

        if (! str_starts_with($website, 'http://') && ! str_starts_with($website, 'https://')) {
            return 'https://'.$website;
        }

        return $website;
    }

    /**
     * Research contacts for a specific territory
     *
     * @return array The formatted contacts data
     */
    public function researchByTerritory(Territory $territory): array
    {
        $contactResearcherPrompt = file_get_contents(app_path('Prompts/contact_researcher_prompt.txt'));
        $fixedWebsite = $this->fixWebsiteUrl($territory->website);

        $address = trim($territory->address_line_1.' '.$territory->address_line_2);
        $location = trim($territory->city_or_region);

        $personalizedPrompt = str_replace(
            ['{website}', '{address}', '{location}'],
            [$fixedWebsite, $address, $location],
            $contactResearcherPrompt
        );

        $promptFilePath = '/tmp/samplepal_prompt.txt';
        file_put_contents($promptFilePath, $personalizedPrompt);

        $claudePath = '/Users/dougsteinberg/.claude/local/claude';

        $allowedTools = 'Playwright WebFetch WebSearch Bash Task';

        $mcpConfigPath = '/tmp/samplepal_mcp_config.json';
        $mcpConfig = [
            'browser' => [
                'launchOptions' => [
                    'headless' => false,
                    'channel' => 'chrome',
                ],
            ],
        ];
        file_put_contents($mcpConfigPath, json_encode($mcpConfig, JSON_PRETTY_PRINT));

        $scriptContent = <<<SCRIPT
#!/bin/bash
export MCP_PLAYWRIGHT_HEADED=1
export CLAUDE_MCP_PLAYWRIGHT_HEADED=1
export MCP_PLAYWRIGHT_CONFIG_PATH="{$mcpConfigPath}"
export PLAYWRIGHT_BROWSER_EXECUTABLE_PATH="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"
export NODE_TLS_REJECT_UNAUTHORIZED=0
export PLAYWRIGHT_BROWSERS_PATH=0

# Run Claude with the prompt
cat {$promptFilePath} | {$claudePath} --print --output-format text --allowedTools '{$allowedTools}'
SCRIPT;

        $commandFilePath = '/tmp/samplepal_claude_command.sh';
        file_put_contents($commandFilePath, $scriptContent);
        chmod($commandFilePath, 0755);

        $claudeCommand = "bash {$commandFilePath}";
        chmod($commandFilePath, 0755);

        exec($claudeCommand, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new \RuntimeException("Error running Claude CLI command (code: {$returnCode})");
        }

        $fullOutput = implode("\n", $output);

        if (preg_match('/```json(.*?)```/s', $fullOutput, $matches)) {
            $jsonData = trim($matches[1]);

            try {
                $data = json_decode($jsonData, true, 512, JSON_THROW_ON_ERROR);

                if (isset($data['contacts']) && is_array($data['contacts'])) {
                    $formattedContacts = [];

                    foreach ($data['contacts'] as $contactData) {
                        $contact = [
                            'territory_id' => $territory->id,
                            'first_name' => $contactData['first_name'] ?? '',
                            'last_name' => $contactData['last_name'] ?? '',
                            'email' => $contactData['email'] ?? '',
                            'job_title' => $contactData['position'] ?? '',
                            'has_been_contacted' => false,
                            'relevance_score' => $contactData['relevance_score'] ?? null,
                        ];

                        if (! empty($contactData['phone'])) {
                            $phoneType = strtolower($contactData['phone_type'] ?? '');
                            if ($phoneType === 'cell') {
                                $contact['cell_phone'] = $contactData['phone'];
                            } elseif ($phoneType === 'office') {
                                $contact['office_phone'] = $contactData['phone'];
                            } else {
                                $contact['cell_phone'] = $contactData['phone'];
                            }
                        }

                        $notes = [];

                        if (! empty($contactData['notes'])) {
                            $notes[] = $contactData['notes'];
                        }

                        if (! empty($contactData['phone_type'])) {
                            $notes[] = 'Phone type: '.$contactData['phone_type'];
                        }

                        if (! empty($data['research_notes'])) {
                            $notes[] = 'Company research notes: '.$data['research_notes'];
                        }

                        $contact['notes'] = ! empty($notes) ? implode("\n\n", $notes) : null;

                        $formattedContacts[] = $contact;
                    }

                    return [
                        'contacts' => $formattedContacts,
                        'research_notes' => $data['research_notes'] ?? null,
                    ];
                }
            } catch (JsonException $e) {
                throw new \RuntimeException('Error parsing JSON data: '.$e->getMessage());
            }
        }

        throw new \RuntimeException('No valid JSON data found in the Claude output');
    }
}
