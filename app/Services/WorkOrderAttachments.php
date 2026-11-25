<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Mime\MimeTypes;

class WorkOrderAttachments
{
    /**
     * Attachments of the given work orders, grouped by work order number.
     *
     * @param  array<int, string>  $woNumbers
     * @return Collection<string, Collection<int, array{id: int, name: string, is_image: bool, exists: bool, url: string, download_url: string}>>
     */
    public function forWorkOrders(array $woNumbers, string $routeName): Collection
    {
        $disk = Storage::disk(config('filesystems.default'));

        return DB::table('attachments')
            ->whereIn('wo_number', $woNumbers)
            ->whereNotNull('file_path')
            ->orderBy('id')
            ->get(['id', 'wo_number', 'file_path'])
            ->groupBy('wo_number')
            ->map(fn (Collection $rows, string $woNumber): Collection => $rows->map(function ($attachment) use ($disk, $routeName, $woNumber): array {
                $filename = basename($attachment->file_path);
                $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

                return [
                    'id' => $attachment->id,
                    'name' => $filename,
                    'is_image' => in_array($extension, ['jpg', 'jpeg', 'png'], true),
                    'exists' => $disk->exists($attachment->file_path),
                    'url' => route($routeName, ['workOrder' => $woNumber, 'attachment' => $attachment->id]),
                    'download_url' => route($routeName, ['workOrder' => $woNumber, 'attachment' => $attachment->id, 'download' => 1]),
                ];
            }));
    }

    /**
     * Streams an attachment inline (images only) or as a download when ?download=1 is passed.
     */
    public function stream(Request $request, string $workOrder, int $attachment): StreamedResponse
    {
        $record = DB::table('attachments')
            ->where('id', $attachment)
            ->where('wo_number', $workOrder)
            ->first(['file_path']);
        abort_if($record === null || ! $record->file_path, 404);

        $disk = Storage::disk(config('filesystems.default'));
        abort_unless($disk->exists($record->file_path), 404);

        $filename = basename($record->file_path);
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mimeType = MimeTypes::getDefault()->getMimeTypes($extension)[0] ?? 'application/octet-stream';

        $copyToOutput = function () use ($disk, $record): void {
            $stream = $disk->readStream($record->file_path);
            abort_if($stream === false, 404);
            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        };

        if ($request->boolean('download')) {
            return response()->streamDownload($copyToOutput, $filename, ['Content-Type' => $mimeType]);
        }

        abort_unless(str_starts_with($mimeType, 'image/'), 404);

        return response()->stream($copyToOutput, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
