using System.Windows;
using System.Windows.Controls;
using System.Windows.Controls.Primitives;
using AnalysisPipelineStudio.ViewModels;

namespace AnalysisPipelineStudio.Views;

public partial class CanvasView : UserControl
{
    public CanvasView()
    {
        InitializeComponent();
    }

    private void OnNodeDragDelta(object sender, DragDeltaEventArgs e)
    {
        if (sender is not Thumb { Tag: CanvasNodeViewModel node } || DataContext is not CanvasViewModel vm) return;
        vm.MoveNode(node, node.X + e.HorizontalChange, node.Y + e.VerticalChange);
    }

    private void OnNodeClicked(object sender, System.Windows.Input.MouseButtonEventArgs e)
    {
        if (sender is not FrameworkElement { DataContext: CanvasNodeViewModel node } || DataContext is not CanvasViewModel vm) return;
        vm.SelectNodeCommand.Execute(node);
    }

    private void OnNodeRightClicked(object sender, System.Windows.Input.MouseButtonEventArgs e)
    {
        if (sender is not FrameworkElement { DataContext: CanvasNodeViewModel node } || DataContext is not CanvasViewModel vm) return;
        var result = MessageBox.Show($"Remove '{node.DisplayName}' from this workflow?", "Remove node", MessageBoxButton.YesNo, MessageBoxImage.Warning);
        if (result == MessageBoxResult.Yes) vm.RemoveNodeCommand.Execute(node);
    }
}
