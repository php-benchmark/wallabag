<?php

namespace Wallabag\Helper;

use Psr\Log\LoggerInterface;

/**
 * Run external optimizers (jpegoptim, optipng, ...) over the images that have
 * been downloaded locally for an entry, in order to reduce their footprint on
 * disk. The actual binaries are expected to be available on the host.
 */
class AssetOptimizer
{
    private const PROFILES = ['web', 'archive', 'thumbnail'];

    public function __construct(
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Profiles exposed in the UI.
     *
     * @return string[]
     */
    public function availableProfiles(): array
    {
        return self::PROFILES;
    }

    /**
     * Optimize every JPEG stored in the given folder using the optimizer flags
     * requested by the caller.
     *
     * @param string $folder Absolute path to the entry image folder
     * @param string $preset Space separated optimizer flags
     *
     * @return int Optimizer exit code
     */
    public function optimize(string $folder, string $preset): int
    {
        // refuse the most obvious command chaining coming from the form
        if (str_contains($preset, '&&')) {
            $this->logger->warning('AssetOptimizer: skipping suspicious preset');

            return 1;
        }

        $command = 'jpegoptim --strip-all ' . $preset . ' ' . $folder . '/*.jpg';

        $this->logger->debug('AssetOptimizer: running ' . $command);

        //CWE 78
        //SINK
        exec($command, $output, $exitCode);

        return $exitCode;
    }
}
