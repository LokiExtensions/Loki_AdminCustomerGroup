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
     * The first of "Copy of X", "Copy of X (2)", "Copy of X (3)" ... that is not in $taken, ignoring case.
     * The name X is shortened, never the prefix or the number, to stay within the group code length.
     *
     * @param string[] $taken
     */
    public function generate(string $source, array $taken = []): string
    {
        $takenKeys = array_map(static fn (string $name): string => mb_strtolower($name), $taken);
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $candidate = $this->candidate($source, $attempt);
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
