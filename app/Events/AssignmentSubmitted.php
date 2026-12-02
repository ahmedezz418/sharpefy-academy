<?php

namespace App\Events;

class AssignmentSubmitted
{
    public function __construct(public int $submissionId) {}
}
