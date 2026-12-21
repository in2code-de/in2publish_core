<?php

declare(strict_types=1);

namespace In2code\In2publishCore\Command\Tools;

/*
 * Copyright notice
 *
 * (c) 2021 in2code.de and the following authors:
 * Oliver Eglseder <oliver.eglseder@in2code.de>
 *
 * All rights reserved
 *
 * This script is part of the TYPO3 project. The TYPO3 project is
 * free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * The GNU General Public License can be found at
 * http://www.gnu.org/copyleft/gpl.html.
 *
 * This script is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * This copyright notice MUST APPEAR in all copies of the script!
 */

use In2code\In2publishCore\Service\Context\ContextServiceInjection;
use In2code\In2publishCore\Service\Environment\EnvironmentServiceInjection;
use In2code\In2publishCore\Testing\Service\TestingServiceInjection;
use In2code\In2publishCore\Testing\Tests\TestResult;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

use function in_array;

use const PHP_EOL;

class TestCommand extends Command
{
    use EnvironmentServiceInjection;
    use ContextServiceInjection;
    use TestingServiceInjection;

    public const EXIT_TESTS_FAILED = 240;
    public const IDENTIFIER = 'in2publish_core:tools:test';

    public function isEnabled(): bool
    {
        return $this->contextService->isLocal();
    }

    /**
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $errOutput = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;
        try {
            $testingResults = $this->testingService->runAllTests();
            $success = true;
            $warnings = false;

            foreach ($testingResults as $testingResult) {
                if (in_array($testingResult->getSeverity(), [TestResult::WARNING, TestResult::SKIPPED], true)) {
                    $warnings = true;
                }
                if ($testingResult->getSeverity() === TestResult::ERROR) {
                    $success = false;
                }
            }
        } catch (Throwable $e) {
            $testingResults = [];
            $success = false;
            $warnings = false;
        }

        $this->environmentService->setTestResult($success, $warnings);

        if (true !== $success) {
            $this->writeErrors($testingResults, $errOutput);
            return static::EXIT_TESTS_FAILED;
        }

        $message = $warnings ? 'All tests passed with warnings' : 'All tests passed';
        $output->writeln($message, OutputInterface::VERBOSITY_VERBOSE);
        return Command::SUCCESS;
    }

    /**
     * @param array<TestResult> $testingResults
     */
    protected function writeErrors(array $testingResults, OutputInterface $errOutput): void
    {
        foreach ($testingResults as $testingResult) {
            if ($testingResult->getSeverity() === TestResult::ERROR) {
                $errOutput->writeln($testingResult->getTranslatedLabel() . PHP_EOL);
                $errOutput->writeln($testingResult->getTranslatedMessages() . PHP_EOL);
            }
        }
    }
}
