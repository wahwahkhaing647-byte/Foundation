<?php
namespace App\Http\Controllers;

use App\Helper\CustomMessages;
use App\Helper\CustomVariables;
use App\Traits\apiResponse;
use App\Traits\CacheHelper;
use App\Traits\configFileHandler;
use App\Traits\serviceHelper;
use App\Traits\viewHelper;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;

abstract class Controller
{
    use AuthorizesRequests, ValidatesRequests;
    use apiResponse, serviceHelper, configFileHandler, viewHelper, CacheHelper;

    protected $service;
    protected CustomVariables $customVariables;
    protected CustomMessages $customMessages;
    protected string $bladeFolder = '';

    public function __construct($service = null)
    {
        $this->customVariables = app(CustomVariables::class);
        $this->customMessages  = app(CustomMessages::class);
        $this->service         = $service;
        $this->bladeFolder     = $service ? class_basename($service) : '';
    }

    public function createPage()
    {
        $model = $this->service->getModelInstance();

        $this->authorize('create', $model::class);

        $dropdowns = $this->buildFormData();

        return view($this->getBladePath(), $dropdowns);
    }

    public function editPage($id = null)
    {
        $id = request()->route('id') ?? $id;

        abort_if($id === null, 404);

        $model = $this->fetchResource($id);

        abort_if(! $model, 404);

        $this->authorize('update', $model);

        $dropdowns = $this->buildFormData($model);

        return view(
            $this->getBladePath(),
            array_merge(['data' => $model], $dropdowns)
        );
    }

    protected function buildFormData(?Model $model = null): array
    {
        return method_exists($this->service, 'getFormData')
            ? $this->service->getFormData($model)
            : $this->buildDropdownData();
    }

    public function index()
    {
        $modelClass = $this->service->getModelInstance()::class;

        $this->authorize('viewAny', $modelClass);

        $role = current_role() ?? 'guest';
        $page = request()->get('page', 1);
        $filters = request()->query();
        unset($filters['page']);

        $items = method_exists($this->service, 'search') && $filters !== []
            ? $this->service->search($filters)
            : $this->rememberCache(
                $modelClass,
                fn() => $this->service->allByRole($role),
                $role . '_page_' . $page,
                60
            );

        $extraData = method_exists($this->service, 'getIndexData')
            ? $this->service->getIndexData()
            : [];

        $serviceName = strtolower(class_basename($this->service));

        $viewData = array_merge(
            [$serviceName => $this->formatModelData($items)],
            $extraData
        );

        if ($this->isApiRequest()) {
            return $this->apiResponse($viewData);
        }

        $view = $this->getBladePath();

        if (request()->ajax()) {
            $resultsView = preg_replace('/\.index$/', '.partials.results', $view);

            if ($resultsView !== $view && view()->exists($resultsView)) {
                return response()->view($resultsView, $viewData);
            }
        }

        return view($view, $viewData);
    }

    public function show($id)
    {
        $id = request()->route('id') ?? $id;
        $model = $this->fetchResource($id);

        $this->authorize('view', $model);

        return $this->isApiRequest()
            ? $this->apiResponse($this->formatModelData($model))
            : view($this->getBladePath(), ['data' => $model]);
    }

    public function store(Request $request)
    {
        $data     = $this->getValidatedData($request);
        $resource = $this->createResource($data);

        if (! $resource) {
            return $this->apiErrorResponse(
                $this->customMessages->getMessage(
                    $this->customVariables->get('ACT_FAIL')
                ),
                500
            );
        }

        if ($this->shouldHandleConfigFile()) {
            $this->handleConfigFile($resource->toArray());
        }

        $successMessage = $this->customMessages->getMessage(
            $this->customVariables->get('CR_SUCC')
        );

        return $this->isApiRequest()
            ? $this->apiResponse(
            $this->formatModelData($resource),
            200,
            $successMessage
        )
            : $this->generateResponse($resource->toArray(), $successMessage);
    }

    public function update(Request $request)
    {
        $id = $request->route('id');

        abort_if($id === null || ! is_numeric($id), 404);

        $id = (int) $id;

        $model = $this->service->findById($id);

        $this->authorize('update', $model);

        $data    = $this->getValidatedData($request);
        $updated = $this->updateResource($model, $data);

        if ($this->shouldHandleConfigFile()) {
            $oldName = $model->name;

            if ($oldName !== $updated->name) {
                $this->removeConfigFileKey($oldName);
                $this->handleConfigFile($updated->toArray());
            }
        }

        $successMessage = $this->customMessages->getMessage(
            $this->customVariables->get('UD_SUCC')
        );

        return $this->isApiRequest()
            ? $this->apiResponse(
            $this->formatModelData($updated),
            200,
            $successMessage
        )
            : $this->generateResponse($updated->toArray(), $successMessage);
    }

    public function destroy($id = null)
    {
        $id = request()->route('id') ?? $id;

        abort_if($id === null || ! is_numeric($id), 404);

        $id = (int) $id;

        $model = $this->fetchResource($id);

        $this->authorize('delete', $model);

        $this->destroyResource($id);

        if ($this->shouldHandleConfigFile()) {
            $this->removeConfigFileKey($model->name);
        }

        $successMessage = $this->customMessages->getMessage(
            $this->customVariables->get('DE_SUCC')
        );

        return $this->isApiRequest()
            ? $this->apiResponse([], 200, $successMessage)
            : $this->generateResponse([], $successMessage);
    }

    protected function formatModelData($items)
    {
        if ($items instanceof Collection) {
            return $items->map(
                fn($item) => $this->formatModelData($item)
            )->all();
        }

        if ($items instanceof Model) {
            return $items->toArray();
        }

        if (is_array($items)) {
            return array_map(
                fn($item) => $this->formatModelData($item),
                $items
            );
        }

        return $items;
    }
}
