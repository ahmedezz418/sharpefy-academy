<?php

namespace App\Events;

class SubmissionReviewed
{
    public function __construct(public int $submissionId) {}
}
