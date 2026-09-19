using System.Windows;
using System.Windows.Controls;
using AnalysisPipelineStudio.ViewModels;

namespace AnalysisPipelineStudio.Views;

public partial class SchemaEditorView : UserControl
{
    public SchemaEditorView()
    {
        InitializeComponent();
    }

    private void OnTreeSelectionChanged(object sender, RoutedPropertyChangedEventArgs<object> e)
    {
        if (DataContext is SchemaEditorViewModel vm && e.NewValue is SchemaNodeViewModel node) vm.SelectedNode = node;
    }

    private void OnSetMappingClicked(object sender, RoutedEventArgs e)
    {
        if (DataContext is not SchemaEditorViewModel vm) return;
        if (StepPicker.SelectedItem is string stepId) vm.SetMappingCommand.Execute(stepId);
    }

    private void OnCreateStepClicked(object sender, RoutedEventArgs e)
    {
        if (DataContext is not SchemaEditorViewModel vm || vm.SelectedNode is null) return;
        if (NewStepStagePicker.SelectedItem is string stageId) vm.CreateStepFromNodeCommand.Execute(stageId);
    }
}
