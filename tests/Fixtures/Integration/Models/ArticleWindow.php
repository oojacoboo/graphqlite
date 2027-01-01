<?php

declare(strict_types=1);

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models;

use TheCodingMachine\GraphQLite\Attributes\Field;
use TheCodingMachine\GraphQLite\Attributes\Input;
use TheCodingMachine\GraphQLite\Attributes\UseInputType;

/** An input whose setter fields stay required: one has no default, the other names its type outright. */
#[Input]
class ArticleWindow
{
    private int $size = 10;

    private int $start = 0;

    /**
     * @param int $size
     *
     * @phpcsSuppress SlevomatCodingStandard.TypeHints.ParameterTypeHint.MissingNativeTypeHint
     */
    #[Field]
    public function setSize($size): void
    {
        $this->size = $size;
    }

    #[Field]
    public function setStart(
        #[UseInputType('Int!')]
        int $start = 0,
    ): void {
        $this->start = $start;
    }

    public function getSize(): int
    {
        return $this->size;
    }

    public function getStart(): int
    {
        return $this->start;
    }
}
