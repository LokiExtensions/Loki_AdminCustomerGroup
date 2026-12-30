<?php

declare(strict_types=1);

namespace Loki\AdminCustomerGroup\Group;

use Magento\Customer\Model\GroupManagement;
use Magento\Framework\Exception\LocalizedException;

class DuplicateName
{
    public const PREFIX = 'Copy of ';
    public const MAX_ATTEMPTS = 99;

    /**
     * "Copy of X", "Copy of X (2)", "Copy of X (3)" ... in the order they are tried.
     * The name X is shortened, never the prefix or the number, to stay within the group code length.
     *
     * @return string[]
     */
    public function candidates(string $source): array
    {
        $candidates = [];
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $candidates[] = $this->candidate($source, $attempt);
        }

        return $candidates;
    }

    /**
     * The first candidate that is not in $taken, ignoring case.
     *
     * @param string[] $taken
     */
    public function generate(string $source, array $taken = []): string
    {
        $takenKeys = array_map(static fn (string $name): string => mb_strtolower($name), $taken);
        foreach ($this->candidates($source) as $candidate) {
            if (!in_array(mb_strtolower($candidate), $takenKeys, true)) {
                return $candidate;
            }
        }

        throw new LocalizedException(__('A unique name for the copy could not be found.'));
    }

    private function candidate(string $source, int $attempt): string
    {
        $suffix = $attempt > 1 ? ' (' . $attempt . ')' : '';
        $room = GroupManagement::GROUP_CODE_MAX_LENGTH - mb_strlen(self::PREFIX) - mb_strlen($suffix);

        return self::PREFIX . rtrim(mb_substr($source, 0, $room), " \f\n\r\t\v\x00") . $suffix;
    }
}
