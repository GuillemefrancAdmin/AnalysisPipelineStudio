using System.Windows;
using System.Windows.Controls;
using AnalysisPipelineStudio.Core.Workflows;
using AnalysisPipelineStudio.ViewModels;

namespace AnalysisPipelineStudio.Views;

public partial class StageEditorView : UserControl
{
    public StageEditorView()
    {
        InitializeComponent();
    }

    private void OnTreeSelectionChanged(object sender, RoutedPropertyChangedEventArgs<object> e)
    {
        if (DataContext is not StageEditorViewModel vm) return;
        switch (e.NewValue)
        {
            case StageDefinition stage:
                vm.SelectedStage = stage;
                vm.SelectedStep = null;
                break;
            case StepDefinition step:
                vm.SelectedStep = step;
                vm.SelectedStage = vm.Draft.Manifest.Stages.FirstOrDefault(s => s.Steps.Contains(step));
                break;
        }
    }
}
