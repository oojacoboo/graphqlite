<?php

namespace TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Controllers;

use TheCodingMachine\GraphQLite\Annotations\Mutation;
use TheCodingMachine\GraphQLite\Annotations\UseInputType;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\Post;
use TheCodingMachine\GraphQLite\Tests\Fixtures\Integration\Models\UpdatePostInput;
use TheCodingMachine\GraphQLite\Undefined;

class PostController
{

    /**
     * @param Post $post
     *
     * @return Post
     */
    #[Mutation]
    public function createPost(Post $post): Post
    {
        return $post;
    }

    #[Mutation]
    public function updatePost(
        int $id,
        #[UseInputType('UpdatePostInput')]
        UpdatePostInput $post,
    ): Post
    {
        $stored = new Post('Stored title');
        $stored->id = $id;

        if ($post->title !== Undefined::VALUE) {
            $stored->title = $post->title;
        }
        if ($post->publishedAt !== Undefined::VALUE) {
            $stored->publishedAt = $post->publishedAt;
        }
        if ($post->comment !== Undefined::VALUE) {
            $stored->setDescription($post->comment);
        }
        if ($post->summary !== Undefined::VALUE) {
            $stored->setSummary($post->summary);
        }
        if ($post->author !== Undefined::VALUE) {
            $stored->author = $post->author;
        }
        if ($post->views !== Undefined::VALUE) {
            $stored->views = $post->views;
        }

        return $stored;
    }
}
