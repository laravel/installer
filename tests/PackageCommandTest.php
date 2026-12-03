<?php

namespace Laravel\Installer\Console\Tests;

use Laravel\Installer\Console\PackageCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Process\Process;

class PackageCommandTest extends TestCase
{
    public function test_it_passes_an_installer_directory_with_spaces_as_one_argument()
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $this->markTestSkipped('This test is for Unix/Linux systems only.');
        }

        $directory = __DIR__.'/../tests-output/package with spaces';

        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        $command = new class extends PackageCommand
        {
            public string $configureOutput = '';

            protected function phpBinary()
            {
                return "printf '%s\\n'";
            }

            protected function runCommands(array $commands, InputInterface $input, OutputInterface $output, ?string $workingPath = null, array $env = [], ?string $taskLabel = null): Process
            {
                $commandline = implode(' && ', $commands);

                $process = Process::fromShellCommandline(str_contains($commandline, 'configure.php') ? $commandline : 'true');
                $process->run();

                if (str_contains($commandline, 'configure.php')) {
                    $this->configureOutput = $process->getOutput();
                }

                return $process;
            }
        };

        $cwd = getcwd();
        chdir($directory);

        try {
            $statusCode = (new CommandTester($command))->execute(['name' => 'my-package'], ['interactive' => false]);
        } finally {
            chdir($cwd);
        }

        $this->assertSame(0, $statusCode);
        $this->assertContains(
            '--installer-dir='.realpath($directory).'/my-package',
            explode(PHP_EOL, trim($command->configureOutput)),
        );
    }
}
