<?php

namespace App\Traits;

trait MultipleOrderNumbersTrait
{
    public function getMultipleOrderNumberList($multipleOrderNumbers): array
    {
        return empty($multipleOrderNumbers) ? [] : array_map(
            'trim',
            preg_split(
                '/[\r\n\t ,;:+"\'|\/\\\\]+/u',
                $multipleOrderNumbers,
                -1,
                PREG_SPLIT_NO_EMPTY
            )
        );
    }
}
