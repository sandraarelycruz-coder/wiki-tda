<?php
namespace App\Support;

use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use ZipArchive;

class EditorialBackup
{
    public static function create(?string $actor=null): int
    {
        $disk=Storage::disk('local');
        $disk->makeDirectory('editorial-backups');
        $path='editorial-backups/'.Str::uuid().'.zip';
        $zip=new ZipArchive();
        if ($zip->open($disk->path($path),ZipArchive::CREATE)!==true) throw new \RuntimeException('No se pudo crear el respaldo.');
        try {
            return DB::transaction(function () use ($zip,$disk,$path,$actor) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
                $fileColumns = ['wiki_attachments'=>'path', 'project_files'=>'file_path', 'carreras'=>'plan_path', 'event_activities'=>'material'];
                foreach (['wiki_articles','wiki_categories','wiki_tags','article_tag','wiki_attachments','projects','project_files','project_members','event_subjects','events','event_activities','activity_registrations','carreras'] as $table) {
                    $rows=DB::table($table)->get();
                    if (!$zip->addFromString($table.'.json',$rows->toJson(JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE))) throw new \RuntimeException('Error al escribir el archivo.');
                    if (isset($fileColumns[$table])) foreach ($rows as $row) {
                        if ($table==='project_files' && !$row->estado) continue;
                        $file=$row->{$fileColumns[$table]};
                        if (!$file) continue;
                        if (!$disk->exists($file) || !$zip->addFile($disk->path($file),'archivos/'.$file)) throw new \RuntimeException('Adjunto no disponible.');
                    }
                }
                if (!$zip->close()) throw new \RuntimeException('No se pudo cerrar el respaldo.');
                $id=DB::table('editorial_backups')->insertGetId(['path'=>$path,'bytes'=>$disk->size($path)]);
                DB::table('administration_log')->insert(['actor'=>$actor??'Sistema','action'=>'Respaldo editorial generado']);
                return $id;
            });
        } catch (\Throwable $e) { unset($zip);$disk->delete($path);throw $e; }
    }
}
