<?php

namespace Phpactor\AmpFsWatch\Watcher\PatternMatching;

use Amp\Promise;
use Phpactor\AmpFsWatch\WatcherProcess;

class PatternWatcherProcess implements WatcherProcess
{
    private WatcherProcess $process;

    /**
     * @var array<string>
     */
    private array $includePatterns;

    private PatternMatcher $matcher;

    /**
     * @var array<string>
     */
    private array $excludePatterns;

    /**
     * @param array<string> $includePatterns
     * @param array<string> $excludePatterns
     */
    public function __construct(WatcherProcess $process, array $includePatterns, array $excludePatterns, ?PatternMatcher $matcher = null)
    {
        $this->process = $process;
        $this->matcher = $matcher ?: new PatternMatcher();
        $this->includePatterns = $includePatterns;
        $this->excludePatterns = $excludePatterns;
    }

    public function stop(): void
    {
        $this->process->stop();
    }


    public function wait(): Promise
    {
        return \Amp\call(function () {
            while (null !== $file = yield $this->process->wait()) {
                if ($this->includePatterns !== []) {
                    $included = false;
                    foreach ($this->includePatterns as $pattern) {
                        if ($this->matcher->matches($file->path(), $pattern)) {
                            $included = true;
                            break;
                        }
                    }
                    if (!$included) {
                        continue;
                    }
                }

                foreach ($this->excludePatterns as $pattern) {
                    if (true === $this->matcher->matches($file->path(), $pattern)) {
                        continue 2;
                    }
                }

                return $file;
            }
        });
    }
}
