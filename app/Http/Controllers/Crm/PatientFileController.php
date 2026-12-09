<?php

namespace App\Http\Controllers\Crm;

use App\Domain\Clinical\ClinicalAccess;
use App\Domain\Documents\DocumentVault;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Crm\Concerns\RendersPdf;
use App\Models\ClinicalRecord;
use App\Models\PatientDocument;
use App\Models\Prescription;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Private files and clinical PDFs. Every download is authorised here and journaled; there is no
 * public or guessable URL (MED-04, MED-05, ACC-02).
 */
class PatientFileController extends Controller
{
    use RendersPdf;

    public function document(PatientDocument $document, DocumentVault $vault): Response
    {
        abort_unless(Gate::allows('documents.view'), 403);
        $disk = Storage::disk(DocumentVault::DISK);
        abort_unless($disk->exists($document->path), 404);
        app(AuditLogger::class)->log('documents.downloaded', $document, ['patient_id' => $document->patient_id]);

        return $disk->download($document->path, $vault->downloadName($document), [
            'Content-Type' => $document->mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Record PDF in the chosen language: labels are translated, clinical text stays as written (MED-04). */
    public function recordPdf(Request $request, ClinicalRecord $record, ClinicalAccess $access): Response
    {
        abort_unless($access->canViewRecord($request->user(), $record), 403);
        $locale = $this->locale($request);
        app(AuditLogger::class)->log('medical_records.exported_pdf', $record, ['patient_id' => $record->patient_id, 'locale' => $locale], null, $record->location_id);

        return $this->pdf('pdf.clinical-record', ['record' => $record->load(['patient', 'specialist', 'location', 'template', 'amendments.user'])], $locale,
            'fisa-'.$record->patient->code.'-'.$record->examined_at->format('Ymd'));
    }

    public function prescriptionPdf(Request $request, Prescription $prescription, ClinicalAccess $access): Response
    {
        abort_unless($access->canViewPrescription($request->user(), $prescription), 403);
        $locale = $this->locale($request);
        app(AuditLogger::class)->log('prescriptions.exported_pdf', $prescription, ['patient_id' => $prescription->patient_id, 'locale' => $locale], null, $prescription->location_id);

        return $this->pdf('pdf.prescription', ['rx' => $prescription->load(['patient', 'specialist', 'location', 'author'])], $locale,
            'prescriptie-'.$prescription->patient->code.'-v'.$prescription->version);
    }

    /** A report export: only its author, only with the export right (RAP-05). */
    public function reportExport(Request $request, string $uuid): Response
    {
        $export = \App\Models\ReportExport::where('uuid', $uuid)->where('user_id', $request->user()->id)->where('status', 'done')->firstOrFail();
        abort_unless(Gate::allows('reports.export'), 403);
        abort_unless($export->path && Storage::disk('local')->exists($export->path), 404);
        app(AuditLogger::class)->log('reports.downloaded', $export, ['report' => $export->report, 'format' => $export->format]);

        return Storage::disk('local')->download($export->path, 'raport-'.$export->report.'-'.$export->created_at->format('Ymd-Hi').'.'.$export->format, [
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }
}
